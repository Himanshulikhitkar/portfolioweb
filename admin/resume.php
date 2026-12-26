<?php
session_start();
// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'header.php'; // Header Include
include '../db.php';  // Database Connection

// =========================================================
// 1. HELPER FUNCTIONS
// =========================================================

function getSet($conn, $key) {
    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : '';
}

// Delete Old File from Server
function deleteOldFile($dbPath) {
    if (!empty($dbPath)) {
        $filePath = "../" . $dbPath; 
        if (file_exists($filePath) && !is_dir($filePath)) {
            unlink($filePath); 
        }
    }
}

// Handle Upload with Custom Naming
function handleUpload($fileArray, $subFolder) {
    if (!isset($fileArray['name']) || $fileArray['name'] == '') {
        return ['status' => false, 'error' => 'No file selected'];
    }
    
    $folder = "../uploads/" . $subFolder . "/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    
    $ext = strtolower(pathinfo($fileArray["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf']; 
    
    if(!in_array($ext, $allowed)) return ['status' => false, 'error' => 'Invalid File Type'];
    
    // Format: manya-rajoriya-[folder]-[timestamp]
    $uniqueNum = time() . rand(100,999);
    $newName = "manya-rajoriya-" . $subFolder . "-" . $uniqueNum . "." . $ext;
    
    if (move_uploaded_file($fileArray["tmp_name"], $folder . $newName)) {
        return ['status' => true, 'path' => "uploads/" . $subFolder . "/" . $newName];
    }
    return ['status' => false, 'error' => 'Upload failed'];
}

function redirect($msg, $anchor = '') {
    $url = 'resume.php' . $anchor;
    echo "<script>alert('$msg'); window.location.href='$url';</script>"; exit();
}

// =========================================================
// 2. BACKEND ACTIONS
// =========================================================

// Update Text Settings
if(isset($_POST['update_text'])) {
    foreach($_POST as $k=>$v) {
        if($k!='update_text') {
            $val = $conn->real_escape_string($v);
            $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$k', '$val') ON DUPLICATE KEY UPDATE setting_value='$val'");
        }
    }
    redirect("Content Updated Successfully!", "");
}

// Upload Hero BG or Resume File
if(isset($_POST['upload_file'])) {
    $key = $_POST['setting_key'];
    $upload = handleUpload($_FILES['file'], 'resume_images');
    
    if($upload['status']) {
        // 1. Delete Old File
        $oldPath = getSet($conn, $key);
        deleteOldFile($oldPath);

        // 2. Update DB
        $path = $upload['path'];
        $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$path') ON DUPLICATE KEY UPDATE setting_value='$path'");
        redirect("File Uploaded Successfully!", "");
    } else {
        redirect("Error: " . $upload['error']);
    }
}

// Generic Module Handler (Stats, Skills, Timeline, Awards, Physical, Languages)
if(isset($_POST['save_module'])) {
    $table = $conn->real_escape_string($_POST['table']);
    $fields = $_POST;
    unset($fields['save_module'], $fields['table'], $fields['edit_id']);
    
    if(!empty($_POST['edit_id'])) {
        $id = intval($_POST['edit_id']);
        $set = [];
        foreach($fields as $k=>$v) $set[] = "$k='".$conn->real_escape_string($v)."'";
        $sql = "UPDATE $table SET ".implode(', ', $set)." WHERE id=$id";
    } else {
        $cols = implode(", ", array_keys($fields));
        $vals = implode("', '", array_map([$conn, 'real_escape_string'], array_values($fields)));
        $sql = "INSERT INTO $table ($cols) VALUES ('$vals')";
    }
    
    // Determine anchor based on table
    $anchor = "#hero";
    if($table == 'resume_stats' || $table == 'resume_skills') $anchor = "#stats";
    if($table == 'resume_timeline') $anchor = "#timeline";
    if($table == 'resume_physical_stats' || $table == 'resume_languages') $anchor = "#pdf_extras";
    if($table == 'resume_awards') $anchor = "#awards";

    if($conn->query($sql)) redirect("Saved Successfully!", $anchor);
    else redirect("Database Error: " . $conn->error);
}

// Upload/Update Gallery Image
if(isset($_POST['upload_gallery'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $path = '';

    // Handle File Upload
    if(isset($_FILES['image']) && $_FILES['image']['name'] != '') {
        $upload = handleUpload($_FILES['image'], 'resume_images');
        if($upload['status']) {
            $path = $upload['path'];
        } else {
            redirect("Error: " . $upload['error']);
        }
    }

    if(!empty($_POST['edit_gallery_id'])) {
        // UPDATE EXISTING
        $id = intval($_POST['edit_gallery_id']);
        
        $sql = "UPDATE resume_gallery SET title='$title'";
        
        // If new image uploaded, delete old and update path
        if($path != '') {
            $oldQ = $conn->query("SELECT image_path FROM resume_gallery WHERE id=$id");
            if($oldQ->num_rows > 0) deleteOldFile($oldQ->fetch_assoc()['image_path']);
            
            $sql .= ", image_path='$path'";
        }
        
        $sql .= " WHERE id=$id";
        
        if($conn->query($sql)) redirect("Gallery Item Updated!", "#gallery");
    } else {
        // INSERT NEW
        if($path == '') redirect("Please upload an image.");
        $conn->query("INSERT INTO resume_gallery (image_path, title) VALUES ('$path', '$title')");
        redirect("Image Added to Gallery Strip!", "#gallery");
    }
}

// Delete Item
if(isset($_GET['delete']) && isset($_GET['table'])) {
    $id = intval($_GET['delete']);
    $table = $conn->real_escape_string($_GET['table']);
    
    // Determine anchor
    $anchor = "";
    if($table == 'resume_gallery') $anchor = "#gallery";
    if($table == 'resume_stats') $anchor = "#stats";
    if($table == 'resume_timeline') $anchor = "#timeline";
    if($table == 'resume_physical_stats' || $table == 'resume_languages') $anchor = "#pdf_extras";

    // If Gallery, delete physical file first
    if($table == 'resume_gallery') {
        $row = $conn->query("SELECT image_path FROM $table WHERE id=$id")->fetch_assoc();
        if($row) deleteOldFile($row['image_path']);
    }

    $conn->query("DELETE FROM $table WHERE id=$id");
    redirect("Item Deleted!", $anchor);
}

// Fetch Data for Edit
$editData = []; $editTable = "";
if(isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $editTable = $_GET['table'];
    $editData = $conn->query("SELECT * FROM $editTable WHERE id=$id")->fetch_assoc();
}

// Fetch Data for Gallery Edit
$galleryEditData = [];
if(isset($_GET['edit_gallery'])) {
    $id = intval($_GET['edit_gallery']);
    $galleryEditData = $conn->query("SELECT * FROM resume_gallery WHERE id=$id")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Resume Admin</title>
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
        input, textarea, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus, textarea:focus { border-color: #8E2DE2; outline: none; background: #fff; }
        textarea { resize: vertical; min-height: 80px; }

        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        .btn-add { background: #27ae60; }
        .btn-update { background: #f39c12; }
        .btn-cancel { background: #95a5a6; }
        .btn-upload { background: #333; color: #fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; font-size:12px; }

        /* Edit Mode Highlight */
        .edit-active { border: 2px solid #f39c12; background: #fffdf9; position: relative; }
        .edit-active::before { content: 'EDIT MODE'; position: absolute; top: 0; right: 0; background: #f39c12; color: #fff; font-size: 10px; padding: 3px 8px; border-bottom-left-radius: 5px; }

        /* Data Lists */
        .data-list { list-style: none; padding: 0; margin: 0; }
        .data-item { background: #f9f9f9; border-bottom: 1px solid #eee; padding: 12px; display: flex; justify-content: space-between; align-items: center; border-radius:6px; margin-bottom:5px; }
        .actions a { text-decoration: none; font-size: 13px; margin-left: 10px; }
        .edit-link { color: #f39c12; } .del-link { color: #e74c3c; }

        /* Gallery Strip */
        .gallery-strip { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 15px; margin-top: 15px; }
        .strip-item { position: relative; border: 1px solid #eee; border-radius: 8px; overflow: hidden; background: #fff; }
        .strip-img { width: 100%; height: 100px; object-fit: cover; cursor: pointer; transition:0.3s; }
        .strip-img:hover { opacity: 0.8; }
        .strip-info { padding: 8px; text-align: center; }
        
        /* Previews */
        .preview-img { height: 100px; object-fit: cover; border-radius: 5px; margin-bottom: 10px; display: block; border:1px solid #ddd; cursor: pointer; }
        
        /* LIGHTBOX STYLES */
        .lightbox-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.95); justify-content: center; align-items: center; flex-direction: column; }
        .lightbox-content { max-width: 90%; max-height: 85vh; border-radius: 5px; box-shadow: 0 0 25px rgba(255,255,255,0.1); }
        .lightbox-close { position: absolute; top: 20px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; }

        @media(max-width: 900px) { .admin-wrapper { grid-template-columns: 1fr; } .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div id="imgLightbox" class="lightbox-modal">
    <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
    <img id="lightboxImg" class="lightbox-content">
</div>

<div class="admin-wrapper">
    
    <div class="admin-sidebar">
        <h3>MANYA ADMIN</h3>
        <a href="#hero" class="sidebar-link"><i class="fa-solid fa-pen-nib"></i> Hero & Bio</a>
        <a href="#stats" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Stats & Focus</a>
        <a href="#timeline" class="sidebar-link"><i class="fa-solid fa-road"></i> Timeline</a>
        <a href="#gallery" class="sidebar-link"><i class="fa-regular fa-images"></i> Gallery Strip</a>
        <a href="#pdf_extras" class="sidebar-link"><i class="fa-solid fa-file-pdf"></i>Physical Stats & Languages</a>
        <a href="#awards" class="sidebar-link"><i class="fa-solid fa-trophy"></i> Awards</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="hero">
            <div class="card-header"><h3 class="card-title">1. Hero & Bio Content</h3></div>
            
            <div class="grid-2">
                <div>
                    <form method="post">
                        <input type="hidden" name="update_text" value="1">
                        <div class="form-group">
                            <label>Subtitle (e.g. The Artist)</label>
                            <input type="text" name="resume_hero_subtitle" value="<?= getSet($conn, 'resume_hero_subtitle') ?>">
                        </div>
                        <div class="form-group">
                            <label>Title (Use &lt;br&gt; for break)</label>
                            <input type="text" name="resume_hero_title" value="<?= htmlspecialchars(getSet($conn, 'resume_hero_title')) ?>">
                        </div>
                        <div class="form-group">
                            <label>Role Description</label>
                            <input type="text" name="resume_hero_role" value="<?= getSet($conn, 'resume_hero_role') ?>">
                        </div>
                        <div class="form-group">
                            <label>Bio Quote</label>
                            <textarea name="resume_bio_quote" style="height:60px;"><?= getSet($conn, 'resume_bio_quote') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Bio Paragraph</label>
                            <textarea name="resume_bio_desc"><?= getSet($conn, 'resume_bio_desc') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Text</button>
                    </form>
                </div>

                <div style="display:flex; flex-direction:column; gap:20px;">
                    <div style="border:2px dashed #ddd; padding:20px; border-radius:8px; text-align:center;">
                        <label>Hero Background Image</label>
                        <?php $bg = getSet($conn, 'resume_hero_bg'); if($bg): ?>
                            <img src="../<?= $bg ?>" class="preview-img" style="margin: 0 auto 10px;" onclick="viewImage('../<?= $bg ?>')">
                            <small>Click image to preview</small>
                        <?php endif; ?>
                        <form method="post" enctype="multipart/form-data" style="margin-top:10px;">
                            <input type="hidden" name="upload_file" value="1"><input type="hidden" name="setting_key" value="resume_hero_bg">
                            <input type="file" name="file" onchange="this.form.submit()" style="margin-bottom:5px;">
                            <br><small style="color:#666;">Select to Auto-Upload & Replace</small>
                        </form>
                    </div>

                   
                </div>
            </div>
        </div>

        <div class="admin-card" id="stats">
            <div class="card-header"><h3 class="card-title">2. Stats & Focus Cards</h3></div>
            
            <div class="grid-2">
                <div>
                    <h4 style="color:#8E2DE2; margin-top:0;">Stats Strip</h4>
                    <form method="post" class="<?= ($editTable=='resume_stats')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_stats">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_stats')?$editData['id']:'' ?>">
                        
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="value" placeholder="Value (100+)" value="<?= ($editTable=='resume_stats')?$editData['value']:'' ?>" required>
                            <input type="text" name="label" placeholder="Label (Projects)" value="<?= ($editTable=='resume_stats')?$editData['label']:'' ?>" required>
                        </div>
                        <button type="submit" class="btn <?= ($editTable=='resume_stats')?'btn-update':'btn-add' ?>" style="margin-top:10px; width:100%;">
                            <?= ($editTable=='resume_stats')?'Update Stat':'Add Stat' ?>
                        </button>
                    </form>

                    <ul class="data-list" style="margin-top:15px;">
                        <?php $res=$conn->query("SELECT * FROM resume_stats"); while($row=$res->fetch_assoc()){ ?>
                            <li class="data-item">
                                <div><strong><?= $row['value'] ?></strong> <small><?= $row['label'] ?></small></div>
                                <div class="actions">
                                    <a href="?edit=<?= $row['id'] ?>&table=resume_stats#stats" class="edit-link">Edit</a>
                                    <a href="?delete=<?= $row['id'] ?>&table=resume_stats" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                </div>

                <div style="border-left:1px solid #eee; padding-left:20px;">
                    <h4 style="color:#8E2DE2; margin-top:0;">Focus Cards</h4>
                    <form method="post" class="<?= ($editTable=='resume_skills')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_skills">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_skills')?$editData['id']:'' ?>">
                        
                        <div class="form-group"><input type="text" name="icon" placeholder="Icon (fa-solid fa-users)" value="<?= ($editTable=='resume_skills')?$editData['icon']:'' ?>" required></div>
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="name" placeholder="Title" value="<?= ($editTable=='resume_skills')?$editData['name']:'' ?>" required>
                            <input type="text" name="description" placeholder="Short Desc" value="<?= ($editTable=='resume_skills')?$editData['description']:'' ?>" required>
                        </div>
                        <button type="submit" class="btn <?= ($editTable=='resume_skills')?'btn-update':'btn-add' ?>" style="margin-top:10px; width:100%;">
                            <?= ($editTable=='resume_skills')?'Update Card':'Add Card' ?>
                        </button>
                    </form>

                    <ul class="data-list" style="margin-top:15px;">
                        <?php $res=$conn->query("SELECT * FROM resume_skills"); while($row=$res->fetch_assoc()){ ?>
                            <li class="data-item">
                                <div><i class="<?= $row['icon'] ?>"></i> <strong><?= $row['name'] ?></strong></div>
                                <div class="actions">
                                    <a href="?edit=<?= $row['id'] ?>&table=resume_skills#stats" class="edit-link">Edit</a>
                                    <a href="?delete=<?= $row['id'] ?>&table=resume_skills" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="admin-card" id="timeline">
            <div class="card-header"><h3 class="card-title">3. Timeline Journey</h3></div>
            
            <form method="post" class="<?= ($editTable=='resume_timeline')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px; margin-bottom:20px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_timeline">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_timeline')?$editData['id']:'' ?>">
                
                <div class="grid-2">
                    <div><label>Year</label><input type="text" name="year" placeholder="2024" value="<?= ($editTable=='resume_timeline')?$editData['year']:'' ?>" required></div>
                    <div><label>Title</label><input type="text" name="title" placeholder="Brand Collaborator" value="<?= ($editTable=='resume_timeline')?$editData['title']:'' ?>" required></div>
                </div>
                <div class="grid-2" style="margin-top:15px;">
                    <div><label>Subtitle</label><input type="text" name="subtitle" placeholder="Social Media Campaigns" value="<?= ($editTable=='resume_timeline')?$editData['subtitle']:'' ?>"></div>
                    <div><label>Order (1, 2, 3...)</label><input type="number" name="layout_order" placeholder="1" value="<?= ($editTable=='resume_timeline')?$editData['layout_order']:'' ?>"></div>
                </div>
                <div class="form-group" style="margin-top:15px;">
                    <label>Description</label>
                    <textarea name="description" required><?= ($editTable=='resume_timeline')?$editData['description']:'' ?></textarea>
                </div>
                
                <button type="submit" class="btn <?= ($editTable=='resume_timeline')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='resume_timeline')?'Update Entry':'Save Entry' ?>
                </button>
                <?php if($editTable=='resume_timeline'): ?><a href="resume.php#timeline" class="btn btn-cancel">Cancel</a><?php endif; ?>
            </form>

            <div class="data-list">
                <?php $res=$conn->query("SELECT * FROM resume_timeline ORDER BY layout_order ASC"); while($row=$res->fetch_assoc()){ ?>
                    <div class="data-item">
                        <div>
                            <span style="background:#8E2DE2; color:white; padding:2px 8px; border-radius:4px; font-size:11px;"><?= $row['year'] ?></span>
                            <strong style="margin-left:10px;"><?= $row['title'] ?></strong>
                            <span style="font-size:12px; color:#666;">- <?= $row['subtitle'] ?></span>
                        </div>
                        <div class="actions">
                            <a href="?edit=<?= $row['id'] ?>&table=resume_timeline#timeline" class="edit-link">Edit</a>
                            <a href="?delete=<?= $row['id'] ?>&table=resume_timeline" class="del-link" onclick="return confirm('Delete?')">Del</a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card" id="gallery">
            <div class="card-header"><h3 class="card-title">4. Resume Gallery Strip</h3></div>
            
            <form method="post" enctype="multipart/form-data" class="<?= (!empty($galleryEditData))?'edit-active':'' ?>" style="padding:15px; border-radius:8px; background:#fafafa; border:1px solid #eee;">
                <input type="hidden" name="upload_gallery" value="1">
                <input type="hidden" name="edit_gallery_id" value="<?= $galleryEditData['id'] ?? '' ?>">
                
                <div class="grid-2">
                    <div>
                        <label>Upload Image <?= (!empty($galleryEditData))?'(Optional to Replace)':'' ?></label>
                        <input type="file" name="image" <?= (!empty($galleryEditData))?'':'required' ?>>
                        <?php if(!empty($galleryEditData)): ?>
                            <small style="color:#666; cursor:pointer;" onclick="viewImage('../<?= $galleryEditData['image_path'] ?>')">
                                <i class="fa-solid fa-eye"></i> View Current Image
                            </small>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label>Overlay Title</label>
                        <input type="text" name="title" placeholder="e.g. Live Performance" value="<?= $galleryEditData['title'] ?? '' ?>" required>
                    </div>
                </div>
                
                <div style="margin-top:15px;">
                    <button type="submit" class="btn <?= (!empty($galleryEditData))?'btn-update':'btn-add' ?>">
                        <?= (!empty($galleryEditData))?'Update Gallery Item':'Add Image' ?>
                    </button>
                    <?php if(!empty($galleryEditData)): ?><a href="resume.php#gallery" class="btn btn-cancel">Cancel</a><?php endif; ?>
                </div>
            </form>
            
            <div class="gallery-strip">
                <?php $res=$conn->query("SELECT * FROM resume_gallery"); 
                if($res->num_rows > 0) {
                    while($row=$res->fetch_assoc()){ ?>
                    <div class="strip-item">
                        <img src="../<?= $row['image_path'] ?>" class="strip-img" onclick="viewImage('../<?= $row['image_path'] ?>')">
                        <div class="strip-info">
                            <div style="font-size:12px; font-weight:600;"><?= $row['title'] ?></div>
                            <div style="margin-top:5px;">
                                <a href="?edit_gallery=<?= $row['id'] ?>#gallery" style="color:#f39c12; font-size:12px; margin-right:5px;"><i class="fa-solid fa-pen"></i></a>
                                <a href="?delete=<?= $row['id'] ?>&table=resume_gallery" style="color:#e74c3c; font-size:12px;" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                            </div>
                        </div>
                    </div>
                <?php } 
                } else { echo "<p style='color:#999; font-size:13px;'>No images in gallery strip.</p>"; } ?>
            </div>
        </div>

        <div class="admin-card" id="pdf_extras">
            <div class="card-header"><h3 class="card-title">5.Physical Stats & Languages</h3></div>
            
            <div class="grid-2">
                <div>
                    <h4 style="color:#8E2DE2; margin-top:0;">Physical Stats</h4>
                    <form method="post" class="<?= ($editTable=='resume_physical_stats')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_physical_stats">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_physical_stats')?$editData['id']:'' ?>">
                        
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="label" placeholder="Label (e.g. Height)" value="<?= ($editTable=='resume_physical_stats')?$editData['label']:'' ?>" required>
                            <input type="text" name="value" placeholder="Value (e.g. 6.0 ft)" value="<?= ($editTable=='resume_physical_stats')?$editData['value']:'' ?>" required>
                        </div>
                        <button type="submit" class="btn <?= ($editTable=='resume_physical_stats')?'btn-update':'btn-add' ?>" style="margin-top:10px; width:100%;">
                            <?= ($editTable=='resume_physical_stats')?'Update Stat':'Add Stat' ?>
                        </button>
                    </form>

                    <ul class="data-list" style="margin-top:15px;">
                        <?php 
                        // Safe check if table exists
                        $check = $conn->query("SHOW TABLES LIKE 'resume_physical_stats'");
                        if($check->num_rows > 0) {
                            $res=$conn->query("SELECT * FROM resume_physical_stats"); 
                            while($row=$res->fetch_assoc()){ ?>
                                <li class="data-item">
                                    <div><strong><?= $row['label'] ?></strong>: <?= $row['value'] ?></div>
                                    <div class="actions">
                                        <a href="?edit=<?= $row['id'] ?>&table=resume_physical_stats#pdf_extras" class="edit-link">Edit</a>
                                        <a href="?delete=<?= $row['id'] ?>&table=resume_physical_stats" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                    </div>
                                </li>
                            <?php } 
                        } else { echo "<p style='color:red; font-size:12px;'>Please create database table 'resume_physical_stats'</p>"; }
                        ?>
                    </ul>
                </div>

                <div style="border-left:1px solid #eee; padding-left:20px;">
                    <h4 style="color:#8E2DE2; margin-top:0;">Languages</h4>
                    <form method="post" class="<?= ($editTable=='resume_languages')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_languages">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_languages')?$editData['id']:'' ?>">
                        
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="language" placeholder="Language (Hindi)" value="<?= ($editTable=='resume_languages')?$editData['language']:'' ?>" required>
                            <input type="text" name="proficiency" placeholder="Level (Fluent)" value="<?= ($editTable=='resume_languages')?$editData['proficiency']:'' ?>" required>
                        </div>
                        <button type="submit" class="btn <?= ($editTable=='resume_languages')?'btn-update':'btn-add' ?>" style="margin-top:10px; width:100%;">
                            <?= ($editTable=='resume_languages')?'Update Lang':'Add Lang' ?>
                        </button>
                    </form>

                    <ul class="data-list" style="margin-top:15px;">
                        <?php 
                        // Safe check if table exists
                        $check = $conn->query("SHOW TABLES LIKE 'resume_languages'");
                        if($check->num_rows > 0) {
                            $res=$conn->query("SELECT * FROM resume_languages"); 
                            while($row=$res->fetch_assoc()){ ?>
                                <li class="data-item">
                                    <div><strong><?= $row['language'] ?></strong> <small>(<?= $row['proficiency'] ?>)</small></div>
                                    <div class="actions">
                                        <a href="?edit=<?= $row['id'] ?>&table=resume_languages#pdf_extras" class="edit-link">Edit</a>
                                        <a href="?delete=<?= $row['id'] ?>&table=resume_languages" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                    </div>
                                </li>
                            <?php } 
                        } else { echo "<p style='color:red; font-size:12px;'>Please create database table 'resume_languages'</p>"; }
                        ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="admin-card" id="awards">
            <div class="card-header"><h3 class="card-title">6. Footer Awards</h3></div>
            <div class="grid-2">
                <div>
                    <form method="post" class="<?= ($editTable=='resume_awards')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="resume_awards">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='resume_awards')?$editData['id']:'' ?>">
                        
                        <div class="form-group"><label>Icon Class</label><input type="text" name="icon" placeholder="fa-solid fa-crown" value="<?= ($editTable=='resume_awards')?$editData['icon']:'' ?>" required></div>
                        <div class="form-group"><label>Award Text</label><input type="text" name="text" placeholder="Award Name" value="<?= ($editTable=='resume_awards')?$editData['text']:'' ?>" required></div>
                        
                        <button type="submit" class="btn <?= ($editTable=='resume_awards')?'btn-update':'btn-add' ?>" style="width:100%;">
                            <?= ($editTable=='resume_awards')?'Update Award':'Save Award' ?>
                        </button>
                    </form>
                </div>
                <div>
                    <ul class="data-list">
                        <?php $res=$conn->query("SELECT * FROM resume_awards"); while($row=$res->fetch_assoc()){ ?>
                            <li class="data-item">
                                <div><i class="<?= $row['icon'] ?>" style="color:#8E2DE2;"></i> <strong><?= $row['text'] ?></strong></div>
                                <div class="actions">
                                    <a href="?edit=<?= $row['id'] ?>&table=resume_awards#awards" class="edit-link">Edit</a>
                                    <a href="?delete=<?= $row['id'] ?>&table=resume_awards" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// LIGHTBOX LOGIC
function viewImage(src) {
    var modal = document.getElementById('imgLightbox');
    var img = document.getElementById('lightboxImg');
    modal.style.display = "flex";
    img.src = src;
}

function closeLightbox() {
    document.getElementById('imgLightbox').style.display = "none";
}

// Close on outside click
window.onclick = function(event) {
    var modal = document.getElementById('imgLightbox');
    if (event.target == modal) {
        closeLightbox();
    }
}
</script>

</body>
</html>