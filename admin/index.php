<?php
session_start();

include 'header.php'; // Header include
include '../db.php';  // Database connection

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// =========================================================
// 1. HELPER FUNCTIONS
// =========================================================

// A. Fetch Setting Value safely
function getSet($conn, $key) {
    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : '';
}

// B. Delete Old File From Server
function deleteOldFile($dbPath) {
    if (!empty($dbPath)) {
        $filePath = "../" . $dbPath; 
        if (file_exists($filePath) && !is_dir($filePath)) {
            unlink($filePath); 
        }
    }
}

// C. Universal File Upload Handler
function handleUpload($fileArray, $subFolder, $prefix) {
    if (!isset($fileArray['name']) || $fileArray['name'] == '') {
        return ['status' => false, 'error' => 'No file selected'];
    }
    
    $folder = "../uploads/" . $subFolder . "/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    
    $ext = strtolower(pathinfo($fileArray["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov'];
    
    if(!in_array($ext, $allowed)) {
        return ['status' => false, 'error' => 'Invalid file type.'];
    }

    $newName = $prefix . "-" . time() . "_" . rand(100,999) . "." . $ext;
    $target = $folder . $newName;
    $dbPath = "uploads/" . $subFolder . "/" . $newName; 

    if (move_uploaded_file($fileArray["tmp_name"], $target)) {
        return ['status' => true, 'path' => $dbPath];
    }
    return ['status' => false, 'error' => 'Upload failed'];
}

// D. Redirect Helper
function redirect($msg, $url) {
    echo "<script>alert('$msg'); window.location.href='$url';</script>";
    exit();
}

// =========================================================
// 2. BACKEND LOGIC (ACTIONS)
// =========================================================

// --- DELETE LOGIC (With Section Return) ---
if (isset($_GET['delete']) && isset($_GET['table'])) {
    $id = intval($_GET['delete']);
    $table = $conn->real_escape_string($_GET['table']);
    
    // Determine return section anchor
    $anchor = isset($_GET['sec']) ? "#".$_GET['sec'] : "";

    // Delete physical file
    if(isset($_GET['path']) && !empty($_GET['path'])) {
        deleteOldFile($_GET['path']);
    }

    $conn->query("DELETE FROM $table WHERE id=$id");
    redirect("Deleted Successfully!", "index.php" . $anchor);
}

// --- UPDATE SETTINGS (TEXT ONLY) ---
if (isset($_POST['update_settings'])) {
    foreach ($_POST as $key => $value) {
        if ($key != 'update_settings') {
            $k = $conn->real_escape_string($key);
            $v = $conn->real_escape_string($value);
            $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$k', '$v') ON DUPLICATE KEY UPDATE setting_value='$v'");
        }
    }
    redirect("Settings Saved!", "index.php");
}

// --- SPECIAL UPLOADS (Hero, Bio, Videos) ---
if (isset($_POST['upload_special'])) {
    $key = $_POST['setting_key'];
    $type = $_POST['file_type']; 
    
    $upload = handleUpload($_FILES['special_file'], $type, 'main-'.$key);
    
    if($upload['status']) {
        $oldPath = getSet($conn, $key);
        deleteOldFile($oldPath); // Delete old

        $path = $upload['path'];
        $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$path') ON DUPLICATE KEY UPDATE setting_value='$path'");
        redirect("Updated Successfully!", "index.php");
    } else {
        redirect("Error: " . $upload['error'], "index.php");
    }
}

// --- GALLERY MEDIA (Upload & Replace) ---
if (isset($_POST['upload_media']) || isset($_POST['replace_media'])) {
    $type = $_POST['type']; 
    $subFolder = ($type == 'vid') ? 'videos' : 'images';
    
    $upload = handleUpload($_FILES['file'], $subFolder, 'gallery-'.$type);

    if($upload['status']) {
        $dbPath = $upload['path'];
        
        if(isset($_POST['edit_media_id']) && !empty($_POST['edit_media_id'])){
            // REPLACE
            $id = intval($_POST['edit_media_id']);
            $oldQ = $conn->query("SELECT file_path FROM gallery_items WHERE id=$id");
            if($oldQ->num_rows > 0) deleteOldFile($oldQ->fetch_assoc()['file_path']);

            $conn->query("UPDATE gallery_items SET file_path='$dbPath', type='$type' WHERE id=$id");
            redirect("Media Replaced!", "index.php#media_sec");
        } else {
            // INSERT
            $conn->query("INSERT INTO gallery_items (file_path, type) VALUES ('$dbPath', '$type')");
            redirect("Media Uploaded!", "index.php#media_sec");
        }
    } else {
        redirect("Upload Error: " . $upload['error'], "index.php#media_sec");
    }
}

// --- MODULE HANDLER (Mosaic, Reviews, etc.) ---
if(isset($_POST['save_module'])){
    $table = $conn->real_escape_string($_POST['table']);
    $fields = $_POST;
    unset($fields['save_module'], $fields['table'], $fields['edit_id'], $fields['old_image']);
    
    // Upload logic
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ""){
        $upload = handleUpload($_FILES['image'], 'images', 'mod-'.$table);
        if($upload['status']){
            if(isset($_POST['old_image']) && !empty($_POST['old_image'])) deleteOldFile($_POST['old_image']);
            $fields['image_path'] = $upload['path'];
        }
    } elseif(isset($_POST['old_image'])) {
        $fields['image_path'] = $_POST['old_image']; 
    }

    // Insert/Update Logic
    if(!empty($_POST['edit_id'])){
        $id = intval($_POST['edit_id']);
        $set = [];
        foreach($fields as $k=>$v) {
            $cleanV = $conn->real_escape_string($v);
            $set[] = "$k='$cleanV'";
        }
        $sql = "UPDATE $table SET ".implode(', ', $set)." WHERE id=$id";
    } else {
        $cols = implode(", ", array_keys($fields));
        $vals = implode("', '", array_map([$conn, 'real_escape_string'], array_values($fields)));
        $sql = "INSERT INTO $table ($cols) VALUES ('$vals')";
    }
    
    if($conn->query($sql)){
        // Redirect back to specific section
        redirect("Saved Successfully!", "index.php#".$table."_sec");
    } else {
        echo "Error: " . $conn->error; exit;
    }
}

// --- 3. FETCH EDIT DATA (General Modules) ---
$editData = [];
$editTable = "";
if(isset($_GET['edit']) && isset($_GET['table'])){
    $id = intval($_GET['edit']);
    $editTable = $conn->real_escape_string($_GET['table']);
    $res = $conn->query("SELECT * FROM $editTable WHERE id=$id");
    if($res && $res->num_rows > 0) {
        $editData = $res->fetch_assoc();
    }
}

// --- 4. FETCH MEDIA EDIT DATA (Specifically for Gallery/Video) ---
$mediaEditData = [];
if(isset($_GET['edit_media'])){
    $mediaId = intval($_GET['edit_media']);
    $mRes = $conn->query("SELECT * FROM gallery_items WHERE id=$mediaId");
    if($mRes && $mRes->num_rows > 0){
        $mediaEditData = $mRes->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        /* ADMIN STYLES */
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
        
        /* Edit Mode Highlight */
        .edit-active { border: 2px solid #f39c12; background: #fffdf9; position: relative; }
        .edit-active::before { content: 'EDIT MODE'; position: absolute; top: 0; right: 0; background: #f39c12; color: #fff; font-size: 10px; padding: 3px 8px; border-bottom-left-radius: 5px; }

        /* Forms */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .grid-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        input, textarea, select, input[type="file"] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus { border-color: #8E2DE2; outline: none; background: #fff; }

        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        .btn-add { background: #27ae60; }
        .btn-update { background: #f39c12; }
        .btn-cancel { background: #95a5a6; }
        
        .btn-act { width: 32px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; font-size: 12px; margin-left: 5px; cursor:pointer; }
        .view { background: #f1c40f; } .edit { background: #3498db; } .del { background: #e74c3c; }

        /* Media */
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 15px; margin-top: 15px; }
        .gallery-item { height: 120px; position: relative; border-radius: 8px; overflow: hidden; border: 1px solid #eee; }
        .gallery-item img, .gallery-item video { width: 100%; height: 100%; object-fit: cover; }
        .gallery-overlay { position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.6); display: flex; justify-content: center; align-items: center; opacity: 0; transition: 0.3s; }
        .gallery-item:hover .gallery-overlay { opacity: 1; }

        /* LIST ITEMS */
        .data-list { margin-top: 20px; display: flex; flex-direction: column; gap: 10px; max-height: 400px; overflow-y: auto; }
        .data-row { display: flex; justify-content: space-between; align-items: center; padding: 15px; background: #f9f9f9; border-radius: 8px; border-left: 4px solid #ddd; }
        .data-row:hover { background: #fff; border-left-color: #8E2DE2; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .data-info { display: flex; align-items: center; gap: 15px; font-size: 13px; }
        .data-info img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }

        /* LIGHTBOX STYLES (NEW) */
        .lightbox-modal {
            display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%;
            overflow: auto; background-color: rgba(0,0,0,0.9);
            justify-content: center; align-items: center; flex-direction: column;
        }
        .lightbox-content { max-width: 80%; max-height: 80vh; border-radius: 5px; box-shadow: 0 0 20px rgba(255,255,255,0.2); }
        .lightbox-close { position: absolute; top: 20px; right: 35px; color: #f1f1f1; font-size: 40px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .lightbox-close:hover { color: #bbb; }

        @media(max-width: 900px) { .admin-wrapper { grid-template-columns: 1fr; } .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div id="mediaLightbox" class="lightbox-modal">
    <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
    <div id="lightboxBody" style="display:flex; justify-content:center; align-items:center; width:100%;">
    </div>
</div>

<div class="admin-wrapper">
    
    <div class="admin-sidebar">
        <h3>MANYA ADMIN</h3>
        <a href="#general" class="sidebar-link"><i class="fa-solid fa-sliders"></i> General & Skills</a>
        <a href="#media_sec" class="sidebar-link"><i class="fa-solid fa-photo-film"></i> Gallery & Videos</a>
        <a href="#mosaic_sec" class="sidebar-link"><i class="fa-solid fa-th"></i> Mosaic Styles</a>
        <a href="#testimonials_sec" class="sidebar-link"><i class="fa-solid fa-comments"></i> Testimonials</a>
        <a href="#timeline_sec" class="sidebar-link"><i class="fa-solid fa-clock"></i> Timeline</a>
        <a href="#benefits_sec" class="sidebar-link"><i class="fa-solid fa-star"></i> Benefits</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="general">
            <div class="card-header"><h3 class="card-title">General Settings & Backgrounds</h3></div>
            
            <form method="post">
                <input type="hidden" name="update_settings" value="1">
                <div class="grid-2">
                    <div class="form-group"><label>CTA Title</label><input type="text" name="cta_title" value="<?= getSet($conn, 'cta_title') ?>"></div>
                    <div class="form-group"><label>Video Sec Title</label><input type="text" name="video_title" value="<?= getSet($conn, 'video_title') ?>"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Hero Title</label><input type="text" name="hero_title" value="<?= getSet($conn, 'hero_title') ?>"></div>
                    <div class="form-group"><label>Hero Subtitle</label><input type="text" name="hero_subtitle" value="<?= getSet($conn, 'hero_subtitle') ?>"></div>
                </div>
                <div class="form-group"><label>Hero Description</label><textarea name="hero_desc" rows="2"><?= getSet($conn, 'hero_desc') ?></textarea></div>
                
                <div class="grid-2">
                    <div class="form-group"><label>Bio Heading</label><input type="text" name="bio_heading" value="<?= getSet($conn, 'bio_heading') ?>"></div>
                    <div class="form-group"><label>Bio Text</label><textarea name="bio_text" rows="2"><?= getSet($conn, 'bio_text') ?></textarea></div>
                </div>

                <h4 style="margin-top:20px; color:#8E2DE2; border-bottom:1px solid #ddd; padding-bottom:5px;">Skills</h4>
                <div class="grid-3">
                    <div class="form-group"><label>Skill 1</label><input type="text" name="skill1_name" value="<?= getSet($conn, 'skill1_name') ?>"><input type="number" name="skill1_val" value="<?= getSet($conn, 'skill1_val') ?>" style="margin-top:5px;" placeholder="%"></div>
                    <div class="form-group"><label>Skill 2</label><input type="text" name="skill2_name" value="<?= getSet($conn, 'skill2_name') ?>"><input type="number" name="skill2_val" value="<?= getSet($conn, 'skill2_val') ?>" style="margin-top:5px;" placeholder="%"></div>
                    <div class="form-group"><label>Skill 3</label><input type="text" name="skill3_name" value="<?= getSet($conn, 'skill3_name') ?>"><input type="number" name="skill3_val" value="<?= getSet($conn, 'skill3_val') ?>" style="margin-top:5px;" placeholder="%"></div>
                </div>
                <h4 style="margin-top:20px; color:#8E2DE2; border-bottom:1px solid #ddd; padding-bottom:5px;">Hero Stats (Numbers)</h4>
                <div class="grid-3">
                    <div class="form-group"><label>Stat 1: Years of Art</label><input type="text" name="stat_years" value="<?= getSet($conn, 'stat_years') ?>" placeholder="e.g. 07+"></div>
                    <div class="form-group"><label>Stat 2: Videos Created</label><input type="text" name="stat_videos" value="<?= getSet($conn, 'stat_videos') ?>" placeholder="e.g. 100+"></div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Save Text & Skills</button>
            </form>

            <h4 style="margin-top:30px; color:#8E2DE2;">Main Images & Background Videos</h4>
            
            <div class="grid-2">
                <div style="border:1px dashed #ccc; padding:15px; border-radius:8px;">
                    <label>Hero Image</label>
                    <img src="../<?= getSet($conn, 'hero_img_path') ?>" style="height:50px; display:block; margin-bottom:5px; cursor:pointer;" onclick="viewMedia('img', '../<?= getSet($conn, 'hero_img_path') ?>')">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="setting_key" value="hero_img_path">
                        <input type="hidden" name="file_type" value="images">
                        <input type="file" name="special_file" required>
                        <button type="submit" name="upload_special" class="btn btn-add" style="margin-top:5px; width:100%; font-size:11px;">Update Hero</button>
                    </form>
                </div>
                <div style="border:1px dashed #ccc; padding:15px; border-radius:8px;">
                    <label>Bio Image</label>
                    <img src="../<?= getSet($conn, 'bio_img_path') ?>" style="height:50px; display:block; margin-bottom:5px; cursor:pointer;" onclick="viewMedia('img', '../<?= getSet($conn, 'bio_img_path') ?>')">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="setting_key" value="bio_img_path">
                        <input type="hidden" name="file_type" value="images">
                        <input type="file" name="special_file" required>
                        <button type="submit" name="upload_special" class="btn btn-add" style="margin-top:5px; width:100%; font-size:11px;">Update Bio</button>
                    </form>
                </div>
            </div>

            <div class="grid-2" style="margin-top:15px;">
                <div style="background:#f0f0ff; border:1px solid #8E2DE2; padding:15px; border-radius:8px;">
                    <label style="color:#8E2DE2;">1. CTA Section Background Video</label>
                    <?php $ctaVid = getSet($conn, 'cta_bg_video'); ?>
                    <?php if($ctaVid): ?>
                        <video src="../<?= $ctaVid ?>" controls style="width:100%; height:120px; background:#000; margin-bottom:5px;"></video>
                    <?php else: ?>
                        <small style="display:block; margin-bottom:5px; color:red;">No Video Uploaded</small>
                    <?php endif; ?>
                    
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="setting_key" value="cta_bg_video">
                        <input type="hidden" name="file_type" value="videos">
                        <input type="file" name="special_file" required accept="video/*">
                        <button type="submit" name="upload_special" class="btn btn-update" style="margin-top:5px; width:100%;">Upload CTA Video</button>
                    </form>
                </div>

                <div style="background:#f0f0ff; border:1px solid #8E2DE2; padding:15px; border-radius:8px;">
                    <label style="color:#8E2DE2;">2. Video Section Background Video</label>
                    <?php $secVid = getSet($conn, 'video_sec_bg_video'); ?>
                    <?php if($secVid): ?>
                        <video src="../<?= $secVid ?>" controls style="width:100%; height:120px; background:#000; margin-bottom:5px;"></video>
                    <?php else: ?>
                        <small style="display:block; margin-bottom:5px; color:red;">No Video Uploaded</small>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="setting_key" value="video_sec_bg_video">
                        <input type="hidden" name="file_type" value="videos">
                        <input type="file" name="special_file" required accept="video/*">
                        <button type="submit" name="upload_special" class="btn btn-update" style="margin-top:5px; width:100%;">Upload Section Video</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="admin-card <?php echo isset($_GET['edit_media']) ? 'edit-active' : ''; ?>" id="media_sec">
            <div class="card-header"><h3 class="card-title">Gallery & Videos</h3></div>
            
            <form method="post" enctype="multipart/form-data" style="background:#fafafa; padding:20px; border-radius:8px; border:1px solid #eee;">
                <div style="font-weight:600; margin-bottom:10px; color:#8E2DE2;">
                    <?php if(isset($_GET['edit_media']) && !empty($mediaEditData)): ?>
                        Replace File (ID: <?= $_GET['edit_media'] ?>) - Currently: <b><?= strtoupper($mediaEditData['type']) ?></b>
                        
                        <div style="margin:10px 0; border:1px solid #ddd; padding:5px; background:#fff; width:fit-content; border-radius:5px;">
                            <?php if($mediaEditData['type'] == 'img'): ?>
                                <img src="../<?= $mediaEditData['file_path'] ?>" style="height:60px; object-fit:cover;">
                            <?php else: ?>
                                <video src="../<?= $mediaEditData['file_path'] ?>" style="height:60px; background:#000;"></video>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        Upload New File
                    <?php endif; ?>
                </div>

                <div class="grid-4" style="grid-template-columns: 2fr 1fr 1fr auto;">
                    <div class="form-group"><input type="file" name="file" required></div>
                    <div class="form-group">
                        <select name="type">
                            <?php 
                                // LOGIC TO AUTO SELECT IMAGE OR VIDEO
                                $selectedType = 'img'; // Default
                                if(isset($mediaEditData['type'])) {
                                    $selectedType = $mediaEditData['type'];
                                }
                            ?>
                            <option value="img" <?= ($selectedType == 'img') ? 'selected' : '' ?>>Image</option>
                            <option value="vid" <?= ($selectedType == 'vid') ? 'selected' : '' ?>>Video</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <?php if(isset($_GET['edit_media'])): ?>
                            <input type="hidden" name="replace_media" value="1">
                            <input type="hidden" name="edit_media_id" value="<?= $_GET['edit_media'] ?>">
                            <button type="submit" class="btn btn-update" style="width:100%">Replace</button>
                        <?php else: ?>
                            <input type="hidden" name="upload_media" value="1">
                            <button type="submit" class="btn btn-add" style="width:100%">Upload</button>
                        <?php endif; ?>
                    </div>
                    <?php if(isset($_GET['edit_media'])): ?><div class="form-group"><a href="index.php#media_sec" class="btn btn-cancel">Cancel</a></div><?php endif; ?>
                </div>
            </form>

            <h4 style="margin-top:20px; border-bottom:1px solid #eee;">Carousel Videos (For Slider)</h4>
            <div class="gallery-grid">
                <?php
                $res = $conn->query("SELECT * FROM gallery_items WHERE type='vid' ORDER BY id DESC");
                while($row = $res->fetch_assoc()){ ?>
                <div class="gallery-item">
                    <video src="../<?= $row['file_path'] ?>"></video>
                    <div class="gallery-overlay">
                        <span onclick="viewMedia('vid', '../<?= $row['file_path'] ?>')" class="btn-act view"><i class="fa-solid fa-play"></i></span>
                        <a href="index.php?edit_media=<?= $row['id'] ?>#media_sec" class="btn-act edit"><i class="fa-solid fa-pen"></i></a>
                        <a href="index.php?delete=<?= $row['id'] ?>&table=gallery_items&path=<?= $row['file_path'] ?>&sec=media_sec" class="btn-act del" onclick="return confirm('Delete this video?')"><i class="fa-solid fa-trash"></i></a>
                    </div>
                </div>
                <?php } ?>
            </div>

            <h4 style="margin-top:20px; border-bottom:1px solid #eee;">Gallery Images</h4>
            <div class="gallery-grid">
                <?php
                $res = $conn->query("SELECT * FROM gallery_items WHERE type='img' ORDER BY id DESC");
                while($row = $res->fetch_assoc()){ ?>
                <div class="gallery-item">
                    <img src="../<?= $row['file_path'] ?>">
                    <div class="gallery-overlay">
                        <span onclick="viewMedia('img', '../<?= $row['file_path'] ?>')" class="btn-act view"><i class="fa-solid fa-eye"></i></span>
                        <a href="index.php?edit_media=<?= $row['id'] ?>#media_sec" class="btn-act edit"><i class="fa-solid fa-pen"></i></a>
                        <a href="index.php?delete=<?= $row['id'] ?>&table=gallery_items&path=<?= $row['file_path'] ?>&sec=media_sec" class="btn-act del" onclick="return confirm('Delete this image?')"><i class="fa-solid fa-trash"></i></a>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'mosaic') ? 'edit-active' : ''; ?>" id="mosaic_sec">
            <div class="card-header"><h3 class="card-title">Mosaic (Dance Styles)</h3></div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="mosaic">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='mosaic')?$editData['id']:'' ?>">
                <input type="hidden" name="old_image" value="<?= $editData['image_path'] ?? '' ?>">
                
                <div class="grid-4">
                    <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= ($editTable=='mosaic')?$editData['title']:'' ?>" required></div>
                    <div class="form-group"><label>Category</label><input type="text" name="category" value="<?= ($editTable=='mosaic')?$editData['category']:'' ?>"></div>
                    <div class="form-group"><label>Layout</label>
                        <select name="layout_class">
                            <option value="tall" <?= (($editData['layout_class']??'')=='tall')?'selected':'' ?>>Tall</option>
                            <option value="wide" <?= (($editData['layout_class']??'')=='wide')?'selected':'' ?>>Wide</option>
                            <option value="large" <?= (($editData['layout_class']??'')=='large')?'selected':'' ?>>Large</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Image</label><input type="file" name="image"></div>
                </div>
                <div class="form-group"><label>Description</label><input type="text" name="description" value="<?= ($editTable=='mosaic')?$editData['description']:'' ?>"></div>
                
                <button type="submit" class="btn <?= ($editTable=='mosaic')?'btn-update':'btn-add' ?>"><?= ($editTable=='mosaic')?'Update Style':'Add New Style' ?></button>
                <?php if($editTable=='mosaic'): ?><a href="index.php#mosaic_sec" class="btn btn-cancel">Cancel</a><?php endif; ?>
            </form>

            <div class="data-list">
                <?php
                $res = $conn->query("SELECT * FROM mosaic");
                while($row = $res->fetch_assoc()){ 
                    $img = $row['image_path'] ? "../".$row['image_path'] : "https://via.placeholder.com/40";
                    echo "<div class='data-row'>
                            <div class='data-info'><img src='$img' onclick=\"viewMedia('img', '$img')\" style='cursor:pointer'> <div><b>{$row['title']}</b><br><small>{$row['category']} ({$row['layout_class']})</small></div></div> 
                            <div>
                                <a href='?edit={$row['id']}&table=mosaic#mosaic_sec' class='btn-act edit'><i class='fa-solid fa-pen'></i></a> 
                                <a href='?delete={$row['id']}&table=mosaic&path={$row['image_path']}&sec=mosaic_sec' class='btn-act del' onclick=\"return confirm('Delete?')\"><i class='fa-solid fa-trash'></i></a>
                            </div>
                          </div>"; 
                } ?>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'testimonials') ? 'edit-active' : ''; ?>" id="testimonials_sec">
            <div class="card-header"><h3 class="card-title">Testimonials</h3></div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="testimonials">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='testimonials')?$editData['id']:'' ?>">
                <input type="hidden" name="old_image" value="<?= $editData['image_path'] ?? '' ?>">
                
                <div class="grid-4">
                    <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= ($editTable=='testimonials')?$editData['name']:'' ?>" required></div>
                    <div class="form-group"><label>Role</label><input type="text" name="role" value="<?= ($editTable=='testimonials')?$editData['role']:'' ?>"></div>
                    <div class="form-group" style="grid-column: span 2;"><label>Review</label><input type="text" name="review" value="<?= ($editTable=='testimonials')?$editData['review']:'' ?>"></div>
                    <div class="form-group"><label>Photo</label><input type="file" name="image"></div>
                </div>
                <button type="submit" class="btn <?= ($editTable=='testimonials')?'btn-update':'btn-add' ?>"><?= ($editTable=='testimonials')?'Update Review':'Add Review' ?></button>
                <?php if($editTable=='testimonials'): ?><a href="index.php#testimonials_sec" class="btn btn-cancel">Cancel</a><?php endif; ?>
            </form>

            <div class="data-list">
                <?php
                $res = $conn->query("SELECT * FROM testimonials");
                while($row = $res->fetch_assoc()){ 
                    $img = $row['image_path'] ? "../".$row['image_path'] : "https://via.placeholder.com/40";
                    echo "<div class='data-row'>
                            <div class='data-info'><img src='$img' onclick=\"viewMedia('img', '$img')\" style='cursor:pointer'> <div><b>{$row['name']}</b><br><small>{$row['role']}</small></div></div> 
                            <div>
                                <a href='?edit={$row['id']}&table=testimonials#testimonials_sec' class='btn-act edit'><i class='fa-solid fa-pen'></i></a> 
                                <a href='?delete={$row['id']}&table=testimonials&path={$row['image_path']}&sec=testimonials_sec' class='btn-act del' onclick=\"return confirm('Delete?')\"><i class='fa-solid fa-trash'></i></a>
                            </div>
                          </div>"; 
                } ?>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'timeline') ? 'edit-active' : ''; ?>" id="timeline_sec">
            <div class="card-header"><h3 class="card-title">Timeline & Benefits</h3></div>
            
            <form method="post" class="grid-4" style="border-bottom:1px dashed #ddd; padding-bottom:20px; margin-bottom:20px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="timeline">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='timeline')?$editData['id']:'' ?>">
                
                <div class="form-group"><label>Year</label><input type="text" name="year" value="<?= ($editTable=='timeline')?$editData['year']:'' ?>" required></div>
                <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= ($editTable=='timeline')?$editData['title']:'' ?>"></div>
                <div class="form-group"><label>Category</label><input type="text" name="category" value="<?= ($editTable=='timeline')?$editData['category']:'' ?>"></div>
                <div class="form-group"><label>Role</label><input type="text" name="role" value="<?= ($editTable=='timeline')?$editData['role']:'' ?>"></div>
                <div class="form-group" style="grid-column: span 2;"><label>Desc</label><input type="text" name="description" value="<?= ($editTable=='timeline')?$editData['description']:'' ?>"></div>
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn <?= ($editTable=='timeline')?'btn-update':'btn-add' ?>" style="width:100%"><?= ($editTable=='timeline')?'Update':'Add Timeline' ?></button>
                </div>
            </form>

            <div class="data-list" style="margin-bottom:40px; border-bottom:2px solid #eee; padding-bottom:20px;">
                <?php
                $res = $conn->query("SELECT * FROM timeline ORDER BY year DESC");
                while($row = $res->fetch_assoc()){ 
                    echo "<div class='data-row'>
                            <div class='data-info'><b>{$row['year']}</b> &nbsp;-&nbsp; {$row['title']} <small>({$row['role']})</small></div> 
                            <div>
                                <a href='?edit={$row['id']}&table=timeline#timeline_sec' class='btn-act edit'><i class='fa-solid fa-pen'></i></a> 
                                <a href='?delete={$row['id']}&table=timeline&sec=timeline_sec' class='btn-act del' onclick=\"return confirm('Delete?')\"><i class='fa-solid fa-trash'></i></a>
                            </div>
                          </div>"; 
                } ?>
            </div>

            <h4 id="benefits_sec" style="color:#8E2DE2;">Benefits / Services</h4>
            <form method="post" class="grid-3">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="benefits">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='benefits')?$editData['id']:'' ?>">
                
                <div class="form-group"><label>Text</label><input type="text" name="text" value="<?= ($editTable=='benefits')?$editData['text']:'' ?>" required></div>
                <div class="form-group"><label>Icon (FontAwesome)</label><input type="text" name="icon" value="<?= ($editTable=='benefits')?$editData['icon']:'fa-solid fa-check-circle' ?>"></div>
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn <?= ($editTable=='benefits')?'btn-update':'btn-add' ?>"><?= ($editTable=='benefits')?'Update Benefit':'Add Benefit' ?></button>
                    <?php if($editTable=='benefits'): ?><a href="index.php#benefits_sec" class="btn btn-cancel" style="margin-left:10px;">Cancel</a><?php endif; ?>
                </div>
            </form>

            <div class="data-list">
                <?php
                $res = $conn->query("SELECT * FROM benefits");
                while($row = $res->fetch_assoc()){ 
                    echo "<div class='data-row'>
                            <div class='data-info'><i class='{$row['icon']}'></i> &nbsp; {$row['text']}</div> 
                            <div>
                                <a href='?edit={$row['id']}&table=benefits#benefits_sec' class='btn-act edit'><i class='fa-solid fa-pen'></i></a> 
                                <a href='?delete={$row['id']}&table=benefits&sec=benefits_sec' class='btn-act del' onclick=\"return confirm('Delete?')\"><i class='fa-solid fa-trash'></i></a>
                            </div>
                          </div>"; 
                } ?>
            </div>
        </div>

    </div>
</div>

<script>
// LIGHTBOX JAVASCRIPT
function viewMedia(type, src) {
    const modal = document.getElementById('mediaLightbox');
    const body = document.getElementById('lightboxBody');
    
    // Clear previous content
    body.innerHTML = '';
    
    if(type === 'img') {
        body.innerHTML = `<img src="${src}" class="lightbox-content" style="object-fit:contain;">`;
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
</script>

</body>
</html>