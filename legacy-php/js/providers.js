const modal = document.getElementById("providerModal");

    function openModal() {
        modal.showModal();
    }

    function closeModal() {
        modal.close();
    }

    modal.addEventListener("click", (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
