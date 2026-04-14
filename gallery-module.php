<?php

$galleryRoot = ""; // Add the directory to the image files here
$folders = scandir($galleryRoot);

foreach ($folders as $folder) {

    if ($folder === "." || $folder === "..") {
        continue;
    }
    $folderPath = $galleryRoot . $folder;

    if (!is_dir($folderPath)) {
        continue;
    }
    $title = strtoupper(str_replace("_", " ", $folder));

    echo "<h5>$title</h5>";

    $descFile = null;
    foreach (scandir($folderPath) as $f) {
        if (strtolower(pathinfo($f, PATHINFO_EXTENSION)) === "txt") {
            $descFile = $folderPath . "/" . $f;
            break; // use first .txt found
        }
    }
    if ($descFile && file_exists($descFile)) {
        $text = trim(file_get_contents($descFile));
        $text = trim(file_get_contents($descFile));

$text = strip_tags($text, '<b><strong><i><em><u><br><a><span>');
$text = nl2br($text);

echo "<p class='gallery-desc'>$text</p>";
    }

    echo "<div class='sepimg'>";

    $images = scandir($folderPath);

    foreach ($images as $file) {

        if ($file === "." || $file === "..") {
            continue;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            continue;
        }

        $fullPath = $folderPath . "/" . $file;

        $name = pathinfo($file, PATHINFO_FILENAME);
        $caption = ucwords(str_replace(["_", "-"], " ", $name));
        $caption = strtoupper($caption);

        echo "
        <div id='albumpicture'>
            <img src='$fullPath' data-caption='$caption' loading='lazy'>
        </div>
        ";
    }
    echo "</div>";
}
?>
<div id="lightbox">
     <span class="nav prev">&#10094;</span>
    <img src="" alt="">
    <span class="nav next">&#10095;</span>
    <p id="lightbox-caption"></p>
    <img src="" alt="">
    <p id="lightbox-caption"></p>
</div>
<script>
document.addEventListener("DOMContentLoaded", function(){
    const lightbox = document.getElementById("lightbox");
    const lightboxImg = lightbox.querySelector("img");
    const caption = document.getElementById("lightbox-caption");

    const images = Array.from(document.querySelectorAll("#albumpicture img"));
    let currentIndex = 0;

    function showImage(index){
        const img = images[index];
        lightboxImg.src = img.src;
        caption.textContent = img.dataset.caption;
        currentIndex = index;
    }

    images.forEach((img, index) => {
        img.addEventListener("click", function(){
            lightbox.style.display = "flex";
            showImage(index);
        });
    });

    function nextImage(){
        let next = (currentIndex + 1) % images.length;
        showImage(next);
    }

    function prevImage(){
        let prev = (currentIndex - 1 + images.length) % images.length;
        showImage(prev);
    }

    document.querySelector(".next").addEventListener("click", function(e){
        e.stopPropagation();
        nextImage();
    });

    document.querySelector(".prev").addEventListener("click", function(e){
        e.stopPropagation();
        prevImage();
    });

    lightbox.addEventListener("click", function(){
        lightbox.style.display = "none";
    });
  
    document.addEventListener("keydown", function(e){
        if(lightbox.style.display === "flex"){
            if(e.key === "Escape"){
                lightbox.style.display = "none";
            }
            if(e.key === "ArrowRight"){
                nextImage();
            }
            if(e.key === "ArrowLeft"){
                prevImage();
            }
        }
    });

});
</script>
