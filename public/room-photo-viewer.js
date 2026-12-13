const roomPhotoViewer = document.getElementById('roomPhotoViewer');
const roomPhotoViewerImage = document.getElementById('roomPhotoViewerImage');
const closeRoomPhotoViewer = document.getElementById('closeRoomPhotoViewer');

if (!roomPhotoViewer || !roomPhotoViewerImage || !closeRoomPhotoViewer) {
    throw new Error('Room photo viewer elements could not be found.');
}

document.querySelectorAll('.room-photo-trigger').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const roomImage = trigger.querySelector('img');

        if (!roomImage) {
            throw new Error('A room photo trigger is missing its image.');
        }

        roomPhotoViewer.classList.toggle(
            'room-photo-viewer--suite',
            trigger.classList.contains('room-photo-trigger--suite')
        );
        roomPhotoViewerImage.src = roomImage.currentSrc || roomImage.src;
        roomPhotoViewerImage.alt = roomImage.alt;
        roomPhotoViewer.showModal();
    });
});

closeRoomPhotoViewer.addEventListener('click', () => {
    roomPhotoViewer.close();
});

roomPhotoViewer.addEventListener('close', () => {
    roomPhotoViewer.classList.remove('room-photo-viewer--suite');
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && roomPhotoViewer.open) {
        event.preventDefault();
        roomPhotoViewer.close();
    }
});

roomPhotoViewer.addEventListener('cancel', (event) => {
    event.preventDefault();
    roomPhotoViewer.close();
});

roomPhotoViewer.addEventListener('click', (event) => {
    if (event.target === roomPhotoViewer) {
        roomPhotoViewer.close();
    }
});
