const listingForm = document.querySelector("[data-listing-form]");
const photoInput = document.querySelector("[data-listing-photo]");
const preview = document.querySelector("[data-photo-preview]");
const previewImage = document.querySelector("[data-photo-preview-image]");
const photoStatus = document.querySelector("[data-photo-status]");

async function resizeListingPhoto(file) {
  if (!file.type.startsWith("image/")) {
    throw new Error("Choose a valid image file.");
  }

  const image = new Image();
  const objectUrl = URL.createObjectURL(file);

  try {
    await new Promise((resolve, reject) => {
      image.onload = resolve;
      image.onerror = () => reject(new Error("This photo format could not be opened. Try JPG, PNG, or WebP."));
      image.src = objectUrl;
    });

    const maxSide = 1600;
    const scale = Math.min(1, maxSide / Math.max(image.naturalWidth, image.naturalHeight));
    if (file.size <= 1.8 * 1024 * 1024 && scale === 1) {
      return file;
    }

    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.82));
    if (!blob) {
      throw new Error("The photo could not be resized. Try a smaller JPG or PNG.");
    }

    const baseName = file.name.replace(/\.[^.]+$/, "") || "clothing-photo";
    return new File([blob], `${baseName}.jpg`, {
      type: "image/jpeg",
      lastModified: Date.now(),
    });
  } finally {
    URL.revokeObjectURL(objectUrl);
  }
}

photoInput?.addEventListener("change", async () => {
  const file = photoInput.files?.[0];
  if (!file) {
    preview.hidden = true;
    return;
  }

  preview.hidden = false;
  photoStatus.textContent = "Preparing photo...";

  try {
    const preparedFile = await resizeListingPhoto(file);
    const transfer = new DataTransfer();
    transfer.items.add(preparedFile);
    photoInput.files = transfer.files;
    previewImage.src = URL.createObjectURL(preparedFile);
    const sizeMb = (preparedFile.size / 1024 / 1024).toFixed(1);
    photoStatus.textContent = `Photo ready (${sizeMb} MB).`;
  } catch (error) {
    photoInput.value = "";
    previewImage.removeAttribute("src");
    photoStatus.textContent = error.message;
  }
});

listingForm?.addEventListener("submit", (event) => {
  const file = photoInput?.files?.[0];
  if (file && file.size > 5 * 1024 * 1024) {
    event.preventDefault();
    photoStatus.textContent = "This photo is still above 5 MB. Choose a smaller image.";
    preview.hidden = false;
  }
});
