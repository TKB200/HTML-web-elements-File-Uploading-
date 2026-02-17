<?php
// Define the target directory for uploads
$targetDir = "uploads/";

// Create the uploads directory if it doesn't exist
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

// Handle AJAX Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["fileToUpload"])) {
    $targetFile = $targetDir . basename($_FILES["fileToUpload"]["name"]);
    $uploadOk = 1;
    $message = "";

    // Check if file already exists
    if (file_exists($targetFile)) {
        $message = "Error: File already exists.";
        $uploadOk = 0;
    }

    // Check file size (e.g., limit to 50MB for better testing of progress)
    if ($_FILES["fileToUpload"]["size"] > 50000000) {
        $message = "Error: File is too large.";
        $uploadOk = 0;
    }

    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $targetFile)) {
            $message = "Success: " . htmlspecialchars(basename($_FILES["fileToUpload"]["name"])) . " has been uploaded.";
        } else {
            $message = "Error: There was an error uploading your file.";
        }
    }

    // If it's an AJAX request, just return the message and exit
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo $message;
        exit;
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>File Upload System with Progress Bar</title>
</head>

<body>

    <h2>File Upload with Progress Bar</h2>

    <form id="uploadForm" enctype="multipart/form-data">
        Select file to upload:
        <input type="file" name="fileToUpload" id="fileToUpload">
        <br><br>
        <input type="button" value="Upload File" onclick="uploadFile()">
    </form>

    <br>
    <!-- Progress Bar -->
    <progress id="progressBar" value="0" max="100" style="width:300px; display:none;"></progress>
    <p id="status"></p>
    <p id="loaded_n_total"></p>

    <hr>

    <h3>Uploaded Files:</h3>
    <ul id="fileList">
        <?php
        if (is_dir($targetDir)) {
            $files = scandir($targetDir);
            foreach ($files as $file) {
                if ($file != "." && $file != "..") {
                    echo "<li><a href='$targetDir$file' target='_blank'>$file</a></li>";
                }
            }
        }
        ?>
    </ul>

    <script>
        function uploadFile() {
            var file = document.getElementById("fileToUpload").files[0];
            if (!file) {
                alert("Please select a file first!");
                return;
            }

            var formdata = new FormData();
            formdata.append("fileToUpload", file);

            var ajax = new XMLHttpRequest();
            ajax.upload.addEventListener("progress", progressHandler, false);
            ajax.addEventListener("load", completeHandler, false);
            ajax.addEventListener("error", errorHandler, false);
            ajax.addEventListener("abort", abortHandler, false);

            // Show progress bar
            document.getElementById("progressBar").style.display = "block";
            document.getElementById("progressBar").value = 0;
            document.getElementById("status").innerText = "Uploading...";

            ajax.open("POST", "index.php");
            // Set header to identify AJAX request in PHP
            ajax.setRequestHeader("X-Requested-With", "XMLHttpRequest");
            ajax.send(formdata);
        }

        function progressHandler(event) {
            var percent = (event.loaded / event.total) * 100;
            document.getElementById("progressBar").value = Math.round(percent);
            document.getElementById("status").innerHTML = Math.round(percent) + "% uploaded... please wait";
            document.getElementById("loaded_n_total").innerHTML = "Uploaded " + event.loaded + " bytes of " + event.total;
        }

        function completeHandler(event) {
            document.getElementById("status").innerHTML = event.target.responseText;
            document.getElementById("progressBar").value = 100;
            // Reload list (simple way: just refresh or append)
            setTimeout(function () { location.reload(); }, 2000);
        }

        function errorHandler(event) {
            document.getElementById("status").innerHTML = "Upload Failed";
        }

        function abortHandler(event) {
            document.getElementById("status").innerHTML = "Upload Aborted";
        }
    </script>

</body>

</html>