/* Suppress the browser context menu throughout the application. */
document.addEventListener('contextmenu', function (event) {
    event.preventDefault();
});
