(() => {
    const openLinkedService = () => {
        const service = document.getElementById(window.location.hash.slice(1));
        if (service?.matches('details.service-tile')) {
            service.open = true;
        }
    };

    window.addEventListener('hashchange', openLinkedService);
    openLinkedService();
})();
