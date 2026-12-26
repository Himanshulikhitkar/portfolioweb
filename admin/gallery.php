<?php
session_start();
// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- INCREASE TIMEOUT & MEMORY ---
ini_set('memory_limit', '512M');
ini_set('max_execution_time', 300);

include 'header.php'; // Header Include
include '../db.php';  // Database Connection

// --- 1. CATEGORY CONFIGURATION ---
$img_categories = [
    'editorial' => 'Editorial',
    'performance' => 'Live Performance',
    'concept' => 'Concept Art',
    'commercial' => 'Brand Shoots'
];

$vid_categories = [
    'commercial' => 'Commercials',
    'concept' => 'Music Videos',
    'social' => 'Social Art'
];

// --- 2. HELPER FUNCTIONS ---

// NEW: Delete Old File from Server
function deleteOldFile($dbPath) {
    if (!empty($dbPath)) {
        // DB stores "uploads/...", we need "../uploads/..." relative to admin
        $filePath = "../" . $dbPath; 
        if (file_exists($filePath) && !is_dir($filePath)) {
            unlink($filePath); 
        }
    }
}

// Upload Handler
function handleUpload($fileArray, $subFolder) {
    if (!isset($fileArray['name']) || $fileArray['name'] == '') return ['status' => false, 'error' => 'No file selected'];
    
    // Create folder
    $folder = "../uploads/" . $subFolder . "/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    
    // Validate Extension
    $ext = strtolower(pathinfo($fileArray["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'webm'];
    
    if(!in_array($ext, $allowed)) return ['status' => false, 'error' => 'Invalid File Type'];
    
    // CUSTOM NAMING
    $uniqueNum = time() . rand(100, 999);
    $newName = "manya-" . $subFolder . "-" . $uniqueNum . "." . $ext;
    
    if (move_uploaded_file($fileArray["tmp_name"], $folder . $newName)) {
        return ['status' => true, 'path' => "uploads/" . $subFolder . "/" . $newName];
    }
    return ['status' => false, 'error' => 'Upload failed. Check permissions.'];
}

// Redirect with Anchor
function redirect($msg, $anchor = '') {
    $url = 'gallery.php' . $anchor;
    echo "<script>alert('$msg'); window.location.href='$url';</script>"; exit();
}

// --- 3. BACKEND ACTIONS ---

// --- A. UPDATE HERO BANNER ---
if(isset($_POST['update_banner'])){
    $h_title = $conn->real_escape_string($_POST['hero_title']);
    $h_subtitle = $conn->real_escape_string($_POST['hero_subtitle']);
    
    // Get current image to delete if replaced
    $q = $conn->query("SELECT hero_image FROM hero_settings WHERE id=1");
    $current = $q->fetch_assoc();
    $file_path = $current['hero_image'];

    // Handle New Image Upload
    if(isset($_FILES['hero_image']) && $_FILES['hero_image']['name'] != ''){
        $upload = handleUpload($_FILES['hero_image'], 'banners'); 
        if($upload['status']){
            // Delete old file
            deleteOldFile($file_path);
            $file_path = $upload['path'];
        } else {
            redirect("Banner Error: " . $upload['error']);
        }
    }

    $sql = "UPDATE hero_settings SET hero_title='$h_title', hero_subtitle='$h_subtitle', hero_image='$file_path' WHERE id=1";
    if($conn->query($sql)){
        redirect("Banner Updated Successfully!", "");
    } else {
        echo "Error: " . $conn->error;
    }
}

// --- B. SAVE/UPDATE GALLERY ITEM ---
if(isset($_POST['save_item'])){
    $type = $_POST['type'];
    $title = $conn->real_escape_string($_POST['title']);
    $subtitle = $conn->real_escape_string($_POST['subtitle']);
    $category = $conn->real_escape_string($_POST['category']);
    $edit_id = !empty($_POST['edit_id']) ? intval($_POST['edit_id']) : null;
    $file_path = $_POST['existing_path'] ?? '';

    // Handle File Upload
    if(isset($_FILES['media_file']) && $_FILES['media_file']['name'] != ''){
        $targetFolder = ($type == 'vid') ? 'videos' : 'images';
        $upload = handleUpload($_FILES['media_file'], $targetFolder);
        
        if($upload['status']){
            // If editing, delete old file
            if($edit_id && !empty($file_path)) {
                // Fetch fresh path from DB to be safe before deleting
                $oldQ = $conn->query("SELECT file_path FROM gallery_items WHERE id=$edit_id");
                if($oldQ->num_rows > 0) deleteOldFile($oldQ->fetch_assoc()['file_path']);
            }
            $file_path = $upload['path'];
        } else {
            redirect("Error: " . $upload['error'], "#add_media");
        }
    }

    if($edit_id){
        // Update
        $sql = "UPDATE gallery_items SET type='$type', file_path='$file_path', title='$title', subtitle='$subtitle', category='$category' WHERE id=$edit_id";
        $msg = "Updated Successfully!";
    } else {
        // Insert
        if(empty($file_path)) redirect("Please select a file.", "#add_media");
        $sql = "INSERT INTO gallery_items (type, file_path, title, subtitle, category) VALUES ('$type', '$file_path', '$title', '$subtitle', '$category')";
        $msg = "Uploaded Successfully!";
    }

    if($conn->query($sql)){
        // Redirect to specific library based on type
        $anchor = ($type == 'vid') ? '#vid_lib' : '#img_lib';
        redirect($msg, $anchor);
    } else {
        echo "Database Error: " . $conn->error;
    }
}

// --- C. DELETE ITEM ---
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    
    // Get file path first
    $q = $conn->query("SELECT file_path FROM gallery_items WHERE id=$id");
    if($q->num_rows > 0){
        $row = $q->fetch_assoc();
        deleteOldFile($row['file_path']); // Delete physical file
    }

    $conn->query("DELETE FROM gallery_items WHERE id=$id");
    redirect("Item Deleted!", "#img_lib");
}

// Fetch Edit Data (Gallery)
$editData = null;
if(isset($_GET['edit'])){
    $id = intval($_GET['edit']);
    $res = $conn->query("SELECT * FROM gallery_items WHERE id=$id");
    if($res) $editData = $res->fetch_assoc();
}

// Fetch Hero Data (Banner)
$heroQuery = $conn->query("SELECT * FROM hero_settings WHERE id=1");
$heroData = $heroQuery->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gallery Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        /* ADMIN STYLES */
        html { scroll-behavior: smooth; }
        body { margin: 0; background: #f4f6f9; font-family: 'Poppins', sans-serif; color: #333; }
        .admin-wrapper { padding: 30px; max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 260px 1fr; gap: 30px; }
        
        /* Sidebar */
        .admin-sidebar { background: #fff; padding: 25px; border-radius: 12px; position: sticky; top: 20px; height: fit-content; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .admin-sidebar h3 { color: #8E2DE2; margin-top: 0; font-size: 18px; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px; }
        .sidebar-link { display: block; padding: 12px 15px; margin-bottom: 8px; color: #555; text-decoration: none; border-radius: 8px; font-weight: 500; font-size: 14px; transition: 0.3s; }
        .sidebar-link:hover, .sidebar-link.active { background: #8E2DE2; color: #fff; padding-left: 20px; }
        .sidebar-link i { margin-right: 10px; width: 20px; text-align: center; }

        /* Cards */
        .admin-card { background: #fff; border-radius: 12px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); scroll-margin-top: 20px; }
        .card-header { border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 25px; }
        .card-title { margin: 0; font-size: 18px; font-weight: 600; color: #333; }
        
        /* Forms */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        input, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus, select:focus { border-color: #8E2DE2; outline: none; background: #fff; }

        /* File Box */
        .file-box { border: 2px dashed #ccc; padding: 20px; text-align: center; background: #fafafa; border-radius: 10px; cursor: pointer; position: relative; transition:0.3s; }
        .file-box:hover { border-color: #8E2DE2; background: #f0f0ff; }
        .file-box input { position: absolute; width: 100%; height: 100%; top: 0; left: 0; opacity: 0; cursor: pointer; }

        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        .btn-cancel { background: #95a5a6; width: 100%; box-sizing: border-box; }
        
        /* Gallery Grid */
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
        .gallery-item { background: #fff; border: 1px solid #eee; border-radius: 8px; overflow: hidden; transition: 0.3s; }
        .gallery-item:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-color: #8E2DE2; }
        
        .media-box { height: 150px; background: #eee; cursor: pointer; position: relative; }
        .media-box:hover::after { content: '\f002'; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.4); color:#fff; display:flex; justify-content:center; align-items:center; font-size:24px; }
        .media-box img, .media-box video { width: 100%; height: 100%; object-fit: cover; }
        
        .info-box { padding: 15px; }
        .info-box h4 { margin: 0 0 5px 0; font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .info-box p { margin: 0; font-size: 12px; color: #777; }
        .cat-badge { font-size: 10px; padding: 2px 8px; border-radius: 10px; background: #eee; display: inline-block; margin-bottom: 5px; }

        .action-bar { border-top: 1px solid #eee; display: flex; }
        .act-btn { flex: 1; text-align: center; padding: 10px; font-size: 12px; text-decoration: none; color: #555; font-weight: 500; }
        .act-btn:hover { background: #f9f9f9; color: #8E2DE2; }
        .act-btn.del:hover { color: #e74c3c; }

        /* Preview */
        #prev-container img, #prev-container video, #banner-prev { max-height: 150px; width: 100%; object-fit: cover; border-radius: 6px; margin-top: 10px; border: 1px solid #ddd; }

        /* LIGHTBOX STYLES */
        .lightbox-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.95); justify-content: center; align-items: center; flex-direction: column; }
        .lightbox-content { max-width: 90%; max-height: 85vh; border-radius: 5px; box-shadow: 0 0 25px rgba(255,255,255,0.1); }
        .lightbox-close { position: absolute; top: 20px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; }

        @media(max-width: 900px) { .admin-wrapper { grid-template-columns: 1fr; } .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div id="mediaLightbox" class="lightbox-modal">
    <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
    <div id="lightboxBody" style="display:flex; justify-content:center; align-items:center; width:100%;"></div>
</div>

<div class="admin-wrapper">
    
    <div class="admin-sidebar">
        <h3>MANYA ADMIN</h3>
        <a href="#banner_section" class="sidebar-link"><i class="fa-solid fa-panorama"></i> Banner Settings</a>
        <a href="#add_media" class="sidebar-link"><i class="fa-solid fa-circle-plus"></i> Add New Media</a>
        <a href="#img_lib" class="sidebar-link"><i class="fa-regular fa-image"></i> Images Library</a>
        <a href="#vid_lib" class="sidebar-link"><i class="fa-solid fa-film"></i> Videos Library</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="banner_section">
            <div class="card-header"><h3 class="card-title">Homepage Hero Banner</h3></div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="update_banner" value="1">
                
                <div class="grid-2">
                    <div>
                        <div class="form-group">
                            <label>Banner Image</label>
                            <div class="file-box">
                                <i class="fa-solid fa-image" style="font-size:20px; color:#8E2DE2; margin-bottom:5px;"></i><br>
                                <span>Change Banner Image</span>
                                <input type="file" name="hero_image" onchange="previewBanner(this)">
                            </div>
                            <img id="banner-prev" src="../<?= $heroData['hero_image'] ?>" alt="Current Banner" onclick="viewMedia('img', this.src)" style="cursor:pointer">
                            <small>Click image to enlarge</small>
                        </div>
                    </div>
                    <div>
                        <div class="form-group">
                            <label>Main Title</label>
                            <input type="text" name="hero_title" value="<?= $heroData['hero_title'] ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input type="text" name="hero_subtitle" value="<?= $heroData['hero_subtitle'] ?>" required>
                        </div>
                        <div class="form-group" style="margin-top:25px;">
                            <button type="submit" class="btn btn-primary">Update Banner</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="admin-card" id="add_media">
            <div class="card-header"><h3 class="card-title"><?= $editData ? 'Edit Gallery Item' : 'Add New Media' ?></h3></div>
            
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="save_item" value="1">
                <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
                <input type="hidden" name="existing_path" value="<?= $editData['file_path'] ?? '' ?>">

                <div class="grid-2">
                    <div>
                        <div class="form-group">
                            <label>Media Type</label>
                            <select name="type" id="typeSelect" onchange="toggleCategories()">
                                <option value="img" <?= ($editData && $editData['type']=='img')?'selected':'' ?>>Image (Still)</option>
                                <option value="vid" <?= ($editData && $editData['type']=='vid')?'selected':'' ?>>Video (Motion)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>File Upload</label>
                            <div class="file-box">
                                <i class="fa-solid fa-cloud-arrow-up" style="font-size:20px; color:#8E2DE2; margin-bottom:5px;"></i><br>
                                <span>Click to Select File</span>
                                <input type="file" name="media_file" onchange="previewFile(this)">
                            </div>
                            <div id="prev-container">
                                <?php if($editData): ?>
                                    <small style="display:block; margin-top:5px; color:#666;">Current Media:</small>
                                    <?php if($editData['type']=='img'): ?>
                                        <img src="../<?= $editData['file_path'] ?>">
                                    <?php else: ?>
                                        <video src="../<?= $editData['file_path'] ?>" controls></video>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" placeholder="e.g. Neon Vibes" value="<?= $editData['title'] ?? '' ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Subtitle / Caption</label>
                            <input type="text" name="subtitle" placeholder="e.g. Commercial Shoot 2024" value="<?= $editData['subtitle'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category" id="categorySelect" required></select>
                        </div>
                        
                        <div class="form-group" style="margin-top:25px;">
                            <button type="submit" class="btn btn-primary" style="margin-bottom:10px;">
                                <?= $editData ? 'Update Item' : 'Upload Item' ?>
                            </button>
                            <?php if($editData): ?>
                                <a href="gallery.php" class="btn btn-cancel">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="admin-card" id="img_lib">
            <div class="card-header"><h3 class="card-title"><i class="fa-regular fa-image"></i> Images Library</h3></div>
            <div class="gallery-grid">
                <?php 
                $res = $conn->query("SELECT * FROM gallery_items WHERE type='img' ORDER BY id DESC");
                if($res->num_rows > 0) {
                    while($row = $res->fetch_assoc()){ 
                ?>
                    <div class="gallery-item">
                        <div class="media-box" onclick="viewMedia('img', '../<?= $row['file_path'] ?>')">
                            <img src="../<?= $row['file_path'] ?>">
                        </div>
                        <div class="info-box">
                            <span class="cat-badge"><?= $row['category'] ?></span>
                            <h4><?= $row['title'] ?></h4>
                            <p><?= $row['subtitle'] ?></p>
                        </div>
                        <div class="action-bar">
                            <a href="?edit=<?= $row['id'] ?>#add_media" class="act-btn"><i class="fa-solid fa-pen"></i> Edit</a>
                            <a href="?delete=<?= $row['id'] ?>" class="act-btn del" onclick="return confirm('Delete image?')"><i class="fa-solid fa-trash"></i> Delete</a>
                        </div>
                    </div>
                <?php 
                    } 
                } else { echo "<p style='color:#777;'>No images uploaded yet.</p>"; }
                ?>
            </div>
        </div>

        <div class="admin-card" id="vid_lib">
            <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-video"></i> Videos Library</h3></div>
            <div class="gallery-grid">
                <?php 
                $res = $conn->query("SELECT * FROM gallery_items WHERE type='vid' ORDER BY id DESC");
                if($res->num_rows > 0) {
                    while($row = $res->fetch_assoc()){ 
                ?>
                    <div class="gallery-item">
                        <div class="media-box" onclick="viewMedia('vid', '../<?= $row['file_path'] ?>')">
                            <video src="../<?= $row['file_path'] ?>"></video>
                        </div>
                        <div class="info-box">
                            <span class="cat-badge" style="background:#fce4ec; color:#c2185b;"><?= $row['category'] ?></span>
                            <h4><?= $row['title'] ?></h4>
                            <p><?= $row['subtitle'] ?></p>
                        </div>
                        <div class="action-bar">
                            <a href="?edit=<?= $row['id'] ?>#add_media" class="act-btn"><i class="fa-solid fa-pen"></i> Edit</a>
                            <a href="?delete=<?= $row['id'] ?>" class="act-btn del" onclick="return confirm('Delete video?')"><i class="fa-solid fa-trash"></i> Delete</a>
                        </div>
                    </div>
                <?php 
                    } 
                } else { echo "<p style='color:#777;'>No videos uploaded yet.</p>"; }
                ?>
            </div>
        </div>

    </div>
</div>

<script>
    // 1. DATA FROM PHP
    const imgCats = <?php echo json_encode($img_categories); ?>;
    const vidCats = <?php echo json_encode($vid_categories); ?>;
    const currentCat = "<?= $editData['category'] ?? '' ?>";

    // 2. TOGGLE CATEGORIES
    function toggleCategories() {
        const type = document.getElementById('typeSelect').value;
        const catSelect = document.getElementById('categorySelect');
        catSelect.innerHTML = ''; 

        const cats = (type === 'img') ? imgCats : vidCats;

        for (const [key, value] of Object.entries(cats)) {
            let option = document.createElement("option");
            option.value = key;
            option.text = value;
            if(key === currentCat) option.selected = true;
            catSelect.appendChild(option);
        }
    }

    // 3. PREVIEW FUNCTIONS
    function previewBanner(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('banner-prev').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewFile(input) {
        const type = document.getElementById('typeSelect').value;
        const container = document.getElementById('prev-container');
        
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                if(type === 'img') {
                    container.innerHTML = `<img src="${e.target.result}" style="width:100%; max-height:200px; object-fit:contain;">`;
                } else {
                    container.innerHTML = `<video src="${e.target.result}" controls style="width:100%; max-height:200px;"></video>`;
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // 4. LIGHTBOX LOGIC
    function viewMedia(type, src) {
        const modal = document.getElementById('mediaLightbox');
        const body = document.getElementById('lightboxBody');
        
        // Clear previous content
        body.innerHTML = '';
        
        if(type === 'img') {
            body.innerHTML = `<img src="${src}" class="lightbox-content" style="max-width:90%; max-height:85vh; object-fit:contain;">`;
        } else if(type === 'vid') {
            body.innerHTML = `<video src="${src}" class="lightbox-content" controls autoplay style="width:80%; max-height:80vh;"></video>`;
        }
        
        modal.style.display = "flex";
    }

    function closeLightbox() {
        const modal = document.getElementById('mediaLightbox');
        const body = document.getElementById('lightboxBody');
        modal.style.display = "none";
        body.innerHTML = ''; // Stop video
    }

    // Close when clicking outside content
    window.onclick = function(event) {
        const modal = document.getElementById('mediaLightbox');
        if (event.target == modal) {
            closeLightbox();
        }
    }

    // Initialize Categories on Load
    toggleCategories();
</script>

</body>
</html>