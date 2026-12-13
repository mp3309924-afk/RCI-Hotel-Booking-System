<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;

class PrivateJsonStore
{
    public function read(string $filename): array
    {
        return $this->access($filename, static fn (array &$data): array => $data, false);
    }

    public function update(string $filename, Closure $callback): mixed
    {
        return $this->access($filename, $callback, true);
    }

    private function access(string $filename, Closure $callback, bool $write): mixed
    {
        $path = Storage::disk('local')->path($filename);

        if (! $write && ! File::exists($path)) {
            $data = [];

            return $callback($data);
        }

        File::ensureDirectoryExists(dirname($path));

        $handle = fopen($path, 'c+');

        if ($handle === false) {
            throw new RuntimeException("Unable to open private data file [{$filename}].");
        }

        $locked = false;

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException("Unable to lock private data file [{$filename}].");
            }

            $locked = true;
            rewind($handle);
            $contents = stream_get_contents($handle);

            if ($contents === false) {
                throw new RuntimeException("Unable to read private data file [{$filename}].");
            }

            try {
                $data = $contents === ''
                    ? []
                    : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException(
                    "Private data file [{$filename}] contains invalid JSON.",
                    previous: $exception,
                );
            }

            if (! is_array($data)) {
                throw new RuntimeException("Private data file [{$filename}] must contain a JSON array or object.");
            }

            $result = $callback($data);

            if ($write) {
                try {
                    $encoded = json_encode(
                        $data,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                    );
                } catch (JsonException $exception) {
                    throw new RuntimeException(
                        "Unable to encode private data file [{$filename}].",
                        previous: $exception,
                    );
                }

                rewind($handle);

                if (! ftruncate($handle, 0)) {
                    throw new RuntimeException("Unable to truncate private data file [{$filename}].");
                }

                if (fwrite($handle, $encoded) !== strlen($encoded) || ! fflush($handle)) {
                    throw new RuntimeException("Unable to write private data file [{$filename}].");
                }
            }

            return $result;
        } finally {
            if ($locked) {
                flock($handle, LOCK_UN);
            }

            fclose($handle);
        }
    }
}
