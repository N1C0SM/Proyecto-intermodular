document.addEventListener("DOMContentLoaded", () => {
const fileInput = document.getElementById("json_file");
    const fileName = document.getElementById("fileName");
    const importButton = document.getElementById("importButton");
    const uploadArea = document.getElementById("uploadArea");

    fileInput.addEventListener("change", () => {
        const file = fileInput.files[0];

        if (!file) {
            fileName.textContent = "";
            importButton.disabled = true;
            return;
        }

        if (!file.name.toLowerCase().endsWith(".json")) {
            fileName.textContent = "Please select a JSON file.";
            importButton.disabled = true;
            fileInput.value = "";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            fileName.textContent = "The file exceeds the 5 MB limit.";
            importButton.disabled = true;
            fileInput.value = "";
            return;
        }

        fileName.textContent = "Selected: " + file.name;
        importButton.disabled = false;
    });

    uploadArea.addEventListener("dragover", (event) => {
        event.preventDefault();
        uploadArea.classList.add("dragover");
    });

    uploadArea.addEventListener("dragleave", () => {
        uploadArea.classList.remove("dragover");
    });

    uploadArea.addEventListener("drop", (event) => {
        event.preventDefault();
        uploadArea.classList.remove("dragover");

        const file = event.dataTransfer.files[0];

        if (!file || !file.name.toLowerCase().endsWith(".json")) {
            fileName.textContent = "Please drop a JSON file.";
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
        fileInput.dispatchEvent(new Event("change"));
    });
});
