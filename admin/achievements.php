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

// Custom Naming Upload Handler
function handleUpload($fileArray, $subFolder) {
    if (!isset($fileArray['name']) || $fileArray['name'] == '') {
        return ['status' => false, 'error' => 'No file selected'];
    }
    
    $folder = "../uploads/" . $subFolder . "/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    
    $ext = strtolower(pathinfo($fileArray["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    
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
    $url = 'achievements.php' . $anchor;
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

// Upload Hero Background (With Cleanup)
if(isset($_POST['upload_hero'])) {
    $upload = handleUpload($_FILES['file'], 'achievements_images');
    if($upload['status']) {
        // Delete Old File
        $oldPath = getSet($conn, 'achieve_hero_bg');
        deleteOldFile($oldPath);

        // Update DB
        $path = $upload['path'];
        $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('achieve_hero_bg', '$path') ON DUPLICATE KEY UPDATE setting_value='$path'");
        redirect("Background Updated!", "");
    } else {
        redirect("Error: " . $upload['error']);
    }
}

// Generic Module Handler (With Cleanup)
if(isset($_POST['save_module'])) {
    $table = $conn->real_escape_string($_POST['table']);
    $fields = $_POST;
    unset($fields['save_module'], $fields['table'], $fields['edit_id'], $fields['img_file']);
    
    // Handle Image Upload inside Module
    if(isset($_FILES['img_file']) && $_FILES['img_file']['name'] != '') {
        $upload = handleUpload($_FILES['img_file'], 'achievements_images');
        if($upload['status']) {
            // If Editing, Delete Old Image
            if(!empty($_POST['edit_id'])) {
                $id = intval($_POST['edit_id']);
                // Check if 'image_path' column exists in table (Timeline/Stats don't have images)
                $cols = $conn->query("SHOW COLUMNS FROM $table LIKE 'image_path'");
                if($cols->num_rows > 0) {
                    $oldQ = $conn->query("SELECT image_path FROM $table WHERE id=$id");
                    if($oldQ->num_rows > 0) deleteOldFile($oldQ->fetch_assoc()['image_path']);
                }
            }
            $fields['image_path'] = $upload['path'];
        }
    }

    if(!empty($_POST['edit_id'])) {
        // UPDATE
        $id = intval($_POST['edit_id']);
        $set = [];
        foreach($fields as $k=>$v) $set[] = "$k='".$conn->real_escape_string($v)."'";
        $sql = "UPDATE $table SET ".implode(', ', $set)." WHERE id=$id";
    } else {
        // INSERT
        $cols = implode(", ", array_keys($fields));
        $vals = implode("', '", array_map([$conn, 'real_escape_string'], array_values($fields)));
        $sql = "INSERT INTO $table ($cols) VALUES ('$vals')";
    }
    
    // Determine anchor
    $anchor = "#hero";
    if($table == 'achieve_stats') $anchor = "#stats";
    if($table == 'achieve_awards') $anchor = "#awards";
    if($table == 'achieve_testimonials') $anchor = "#testimonials";
    if($table == 'achieve_stage') $anchor = "#stage";
    if($table == 'achieve_timeline') $anchor = "#timeline";
    if($table == 'achieve_press') $anchor = "#press";

    if($conn->query($sql)) redirect("Saved Successfully!", $anchor);
    else echo "Error: " . $conn->error;
}

// Delete Logic (With Cleanup)
if(isset($_GET['delete']) && isset($_GET['table'])) {
    $id = intval($_GET['delete']);
    $table = $conn->real_escape_string($_GET['table']);
    
    // Determine anchor
    $anchor = "";
    if($table == 'achieve_awards') $anchor = "#awards";
    if($table == 'achieve_testimonials') $anchor = "#testimonials";
    if($table == 'achieve_stage') $anchor = "#stage";
    if($table == 'achieve_press') $anchor = "#press";

    // Delete File if table has images
    $cols = $conn->query("SHOW COLUMNS FROM $table LIKE 'image_path'");
    if($cols->num_rows > 0) {
        $row = $conn->query("SELECT image_path FROM $table WHERE id=$id")->fetch_assoc();
        if($row) deleteOldFile($row['image_path']);
    }

    $conn->query("DELETE FROM $table WHERE id=$id");
    redirect("Item Deleted!", $anchor);
}

// Fetch Edit Data
$editData = []; $editTable = "";
if(isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $editTable = $_GET['table'];
    $editData = $conn->query("SELECT * FROM $editTable WHERE id=$id")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Achievements Admin</title>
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
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        input, textarea, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus, textarea:focus, select:focus { border-color: #8E2DE2; outline: none; background: #fff; }
        textarea { resize: vertical; min-height: 80px; }

        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        .btn-add { background: #27ae60; }
        .btn-update { background: #f39c12; }
        .btn-cancel { background: #95a5a6; }
        
        /* Edit Mode Highlight */
        .edit-active { border: 2px solid #f39c12; background: #fffdf9; position: relative; }
        .edit-active::before { content: 'EDIT MODE'; position: absolute; top: 0; right: 0; background: #f39c12; color: #fff; font-size: 10px; padding: 3px 8px; border-bottom-left-radius: 5px; }

        /* Data Lists */
        .data-list { list-style: none; padding: 0; margin: 0; }
        .data-item { background: #f9f9f9; border-bottom: 1px solid #eee; padding: 12px; display: flex; justify-content: space-between; align-items: center; border-radius:6px; margin-bottom:5px; }
        .actions a { text-decoration: none; font-size: 13px; margin-left: 10px; }
        .edit-link { color: #f39c12; } .del-link { color: #e74c3c; }

        /* Image Tiles */
        .image-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; margin-top: 15px; }
        .image-tile { position: relative; border: 1px solid #eee; border-radius: 8px; overflow: hidden; background: #fff; }
        .tile-img { width: 100%; height: 120px; object-fit: cover; cursor: pointer; transition: 0.3s; }
        .tile-img:hover { opacity: 0.8; }
        .tile-content { padding: 8px; text-align: center; font-size: 12px; }
        .tile-actions { display: flex; justify-content: center; gap: 5px; padding-bottom: 8px; }
        .btn-icon { width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; border-radius: 4px; color: #fff; text-decoration: none; font-size: 12px; }
        .btn-edit-sm { background: #f39c12; } .btn-del-sm { background: #e74c3c; }

        /* Testimonial Avatar */
        .testimonial-grid .tile-img { height: 60px; width: 60px; border-radius: 50%; margin: 10px auto 0; border: 2px solid #8E2DE2; }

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
        <a href="#hero" class="sidebar-link"><i class="fa-solid fa-image"></i> Hero</a>
        <a href="#stats" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Stats</a>
        <a href="#awards" class="sidebar-link"><i class="fa-solid fa-award"></i> Awards</a>
        <a href="#testimonials" class="sidebar-link"><i class="fa-solid fa-comment-dots"></i> Testimonials</a>
        <a href="#stage" class="sidebar-link"><i class="fa-solid fa-globe"></i> Stage Scroll</a>
        <a href="#timeline" class="sidebar-link"><i class="fa-solid fa-road"></i> Timeline</a>
        <a href="#press" class="sidebar-link"><i class="fa-solid fa-newspaper"></i> Press</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="hero">
            <div class="card-header"><h3 class="card-title">1. Hero Section</h3></div>
            
            <div class="grid-2">
                <div>
                    <form method="post">
                        <input type="hidden" name="update_text" value="1">
                        <div class="form-group"><label>Eyebrow Text</label><input type="text" name="achieve_hero_eyebrow" value="<?= getSet($conn, 'achieve_hero_eyebrow') ?>"></div>
                        <div class="form-group"><label>Main Title (Use &lt;br&gt;)</label><input type="text" name="achieve_hero_title" value="<?= htmlspecialchars(getSet($conn, 'achieve_hero_title')) ?>"></div>
                        <div class="form-group"><label>Subtitle</label><textarea name="achieve_hero_sub" rows="3"><?= getSet($conn, 'achieve_hero_sub') ?></textarea></div>
                        <button type="submit" class="btn btn-primary">Update Text</button>
                    </form>
                </div>
                <div style="text-align:center;">
                    <label>Current Background</label>
                    <?php $heroBg = getSet($conn, 'achieve_hero_bg'); ?>
                    <img src="../<?= $heroBg ?>" style="height:120px; width:100%; object-fit:cover; border-radius:8px; margin-bottom:15px; border:1px solid #eee; cursor:pointer;" onclick="viewImage('../<?= $heroBg ?>')">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="upload_hero" value="1">
                        <input type="file" name="file" onchange="this.form.submit()" style="margin-bottom:10px;">
                        <button type="submit" class="btn btn-add" style="width:auto; font-size:12px;">Upload New BG</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="admin-card" id="stats">
            <div class="card-header"><h3 class="card-title">2. Key Statistics</h3></div>
            
            <div class="grid-2">
                <div>
                    <form method="post" class="<?= ($editTable=='achieve_stats')?'edit-active':'' ?>" style="background:#fafafa; padding:15px; border-radius:8px;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_stats">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_stats')?$editData['id']:'' ?>">
                        
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="number" placeholder="Value (500+)" value="<?= ($editTable=='achieve_stats')?$editData['number']:'' ?>" required>
                            <input type="text" name="label" placeholder="Label (Shows)" value="<?= ($editTable=='achieve_stats')?$editData['label']:'' ?>" required>
                        </div>
                        <button type="submit" class="btn <?= ($editTable=='achieve_stats')?'btn-update':'btn-add' ?>" style="margin-top:10px; width:100%;">
                            <?= ($editTable=='achieve_stats')?'Update Stat':'Add Stat' ?>
                        </button>
                    </form>
                </div>
                <div>
                    <ul class="data-list">
                        <?php $res=$conn->query("SELECT * FROM achieve_stats"); while($row=$res->fetch_assoc()){ ?>
                            <li class="data-item">
                                <div><b style="color:#8E2DE2;"><?= $row['number'] ?></b> <?= $row['label'] ?></div>
                                <div class="actions">
                                    <a href="?edit=<?= $row['id'] ?>&table=achieve_stats&anchor=stats" class="edit-link">Edit</a>
                                    <a href="?delete=<?= $row['id'] ?>&table=achieve_stats" class="del-link" onclick="return confirm('Delete?')">Del</a>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="admin-card" id="awards">
            <div class="card-header"><h3 class="card-title">3. Awards & Recognition</h3></div>
            
            <form method="post" enctype="multipart/form-data" class="<?= ($editTable=='achieve_awards')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px; margin-bottom:20px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_awards">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_awards')?$editData['id']:'' ?>">
                
                <div class="grid-2">
                    <div>
                        <div class="form-group"><label>Year</label><input type="text" name="year" value="<?= ($editTable=='achieve_awards')?$editData['year']:'' ?>" required placeholder="2024"></div>
                        <div class="form-group"><label>Icon (FontAwesome)</label><input type="text" name="icon" value="<?= ($editTable=='achieve_awards')?$editData['icon']:'' ?>" required placeholder="fa-solid fa-trophy"></div>
                        <div class="form-group">
                            <label>Proof Image <?= ($editTable=='achieve_awards')?'(Optional)':'' ?></label>
                            <input type="file" name="img_file">
                            <?php if(($editTable=='achieve_awards') && !empty($editData['image_path'])): ?>
                                <small>Current: <a href="javascript:void(0)" onclick="viewImage('../<?= $editData['image_path'] ?>')">View Image</a></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= ($editTable=='achieve_awards')?$editData['title']:'' ?>" required placeholder="Award Name"></div>
                        <div class="form-group"><label>Description</label><textarea name="description" required placeholder="Short description..."><?= ($editTable=='achieve_awards')?$editData['description']:'' ?></textarea></div>
                    </div>
                </div>
                <button type="submit" class="btn <?= ($editTable=='achieve_awards')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='achieve_awards')?'Update Award':'Save Award' ?>
                </button>
                <?php if($editTable=='achieve_awards') echo "<a href='achievements.php' class='btn btn-cancel'>Cancel</a>"; ?>
            </form>
            
            <ul class="data-list">
                <?php $res=$conn->query("SELECT * FROM achieve_awards ORDER BY year DESC"); while($row=$res->fetch_assoc()){ ?>
                    <li class="data-item">
                        <div>
                            <i class="<?= $row['icon'] ?>" style="color:#8E2DE2; margin-right:10px;"></i>
                            <strong><?= $row['title'] ?></strong> <span style="font-size:12px; color:#777;">(<?= $row['year'] ?>)</span>
                            <?php if($row['image_path']): ?>
                                <span style="font-size:12px; margin-left:10px; cursor:pointer; color:#2980b9;" onclick="viewImage('../<?= $row['image_path'] ?>')"><i class="fa-solid fa-image"></i> Image</span>
                            <?php endif; ?>
                        </div>
                        <div class="actions">
                            <a href="?edit=<?= $row['id'] ?>&table=achieve_awards&anchor=awards" class="edit-link">Edit</a>
                            <a href="?delete=<?= $row['id'] ?>&table=achieve_awards" class="del-link" onclick="return confirm('Delete?')">Del</a>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        </div>

        <div class="admin-card" id="testimonials">
            <div class="card-header"><h3 class="card-title">4. Testimonials</h3></div>
            
            <form method="post" enctype="multipart/form-data" class="<?= ($editTable=='achieve_testimonials')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_testimonials">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_testimonials')?$editData['id']:'' ?>">
                
                <div class="grid-2">
                    <div>
                        <div class="form-group"><label>Name</label><input type="text" name="name" value="<?= ($editTable=='achieve_testimonials')?$editData['name']:'' ?>" required></div>
                        <div class="form-group"><label>Role</label><input type="text" name="role" value="<?= ($editTable=='achieve_testimonials')?$editData['role']:'' ?>" required></div>
                        <div class="form-group">
                            <label>Photo <?= ($editTable=='achieve_testimonials')?'(Optional)':'' ?></label>
                            <input type="file" name="img_file" <?= ($editTable=='achieve_testimonials')?'':'required' ?>>
                        </div>
                    </div>
                    <div>
                        <div class="form-group"><label>Quote</label><textarea name="quote" style="height:120px;" required><?= ($editTable=='achieve_testimonials')?$editData['quote']:'' ?></textarea></div>
                    </div>
                </div>
                <button type="submit" class="btn <?= ($editTable=='achieve_testimonials')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='achieve_testimonials')?'Update Testimonial':'Save Testimonial' ?>
                </button>
                <?php if($editTable=='achieve_testimonials') echo "<a href='achievements.php#testimonials' class='btn btn-cancel'>Cancel</a>"; ?>
            </form>
            
            <div class="image-grid testimonial-grid">
                <?php $res=$conn->query("SELECT * FROM achieve_testimonials"); while($row=$res->fetch_assoc()){ ?>
                    <div class="image-tile">
                        <img src="../<?= $row['image_path'] ?>" class="tile-img" onclick="viewImage('../<?= $row['image_path'] ?>')">
                        <div class="tile-content">
                            <b><?= $row['name'] ?></b><br>
                            <span style="color:#777;"><?= $row['role'] ?></span>
                        </div>
                        <div class="tile-actions">
                            <a href="?edit=<?= $row['id'] ?>&table=achieve_testimonials&anchor=testimonials" class="btn-icon btn-edit-sm"><i class="fa-solid fa-pen"></i></a>
                            <a href="?delete=<?= $row['id'] ?>&table=achieve_testimonials" class="btn-icon btn-del-sm" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card" id="stage">
            <div class="card-header"><h3 class="card-title">5. Global Footprint</h3></div>
            
            <form method="post" enctype="multipart/form-data" class="<?= ($editTable=='achieve_stage')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_stage">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_stage')?$editData['id']:'' ?>">

                <div class="grid-3">
                    <div class="form-group"><label>Location</label><input type="text" name="location" value="<?= ($editTable=='achieve_stage')?$editData['location']:'' ?>" required placeholder="e.g. Dubai"></div>
                    <div class="form-group"><label>Event Title</label><input type="text" name="title" value="<?= ($editTable=='achieve_stage')?$editData['title']:'' ?>" required placeholder="e.g. Global Village"></div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" name="img_file" <?= ($editTable=='achieve_stage')?'':'required' ?>>
                    </div>
                </div>
                <button type="submit" class="btn <?= ($editTable=='achieve_stage')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='achieve_stage')?'Update Stage Item':'Save Stage Item' ?>
                </button>
                <?php if($editTable=='achieve_stage') echo "<a href='achievements.php#stage' class='btn btn-cancel'>Cancel</a>"; ?>
            </form>

             <div class="image-grid">
                <?php $res=$conn->query("SELECT * FROM achieve_stage"); while($row=$res->fetch_assoc()){ ?>
                    <div class="image-tile">
                        <img src="../<?= $row['image_path'] ?>" class="tile-img" onclick="viewImage('../<?= $row['image_path'] ?>')">
                        <div class="tile-content">
                            <b><?= $row['location'] ?></b><br><?= $row['title'] ?>
                        </div>
                        <div class="tile-actions">
                            <a href="?edit=<?= $row['id'] ?>&table=achieve_stage&anchor=stage" class="btn-icon btn-edit-sm"><i class="fa-solid fa-pen"></i></a>
                            <a href="?delete=<?= $row['id'] ?>&table=achieve_stage" class="btn-icon btn-del-sm" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card" id="timeline">
            <div class="card-header"><h3 class="card-title">6. Success Timeline</h3></div>
            
            <form method="post" class="<?= ($editTable=='achieve_timeline')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px; margin-bottom:20px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_timeline">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_timeline')?$editData['id']:'' ?>">
                
                <div class="grid-2">
                    <div class="form-group"><label>Year</label><input type="text" name="year" value="<?= ($editTable=='achieve_timeline')?$editData['year']:'' ?>" placeholder="2024" required></div>
                    <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= ($editTable=='achieve_timeline')?$editData['title']:'' ?>" placeholder="Viral Sensation" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" required><?= ($editTable=='achieve_timeline')?$editData['description']:'' ?></textarea></div>
                
                <button type="submit" class="btn <?= ($editTable=='achieve_timeline')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='achieve_timeline')?'Update Timeline':'Save Timeline' ?>
                </button>
                <?php if($editTable=='achieve_timeline') echo "<a href='achievements.php#timeline' class='btn btn-cancel'>Cancel</a>"; ?>
            </form>
            
            <ul class="data-list">
                <?php $res=$conn->query("SELECT * FROM achieve_timeline ORDER BY year DESC"); while($row=$res->fetch_assoc()){ ?>
                    <li class="data-item">
                        <div><span style="background:#8E2DE2; color:white; padding:2px 8px; border-radius:4px; font-size:12px; margin-right:10px;"><?= $row['year'] ?></span> <b><?= $row['title'] ?></b></div>
                        <div class="actions">
                            <a href="?edit=<?= $row['id'] ?>&table=achieve_timeline&anchor=timeline" class="edit-link">Edit</a>
                            <a href="?delete=<?= $row['id'] ?>&table=achieve_timeline" class="del-link" onclick="return confirm('Delete?')">Del</a>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        </div>

        <div class="admin-card" id="press">
            <div class="card-header"><h3 class="card-title">7. Press & Media</h3></div>
            
            <form method="post" enctype="multipart/form-data" class="<?= ($editTable=='achieve_press')?'edit-active':'' ?>" style="background:#fafafa; padding:20px; border-radius:8px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="achieve_press">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='achieve_press')?$editData['id']:'' ?>">

                <div class="grid-3">
                    <div class="form-group"><label>Tag (e.g. Magazine)</label><input type="text" name="tag" value="<?= ($editTable=='achieve_press')?$editData['tag']:'' ?>" required></div>
                    <div class="form-group">
                        <label>Layout Size</label>
                        <select name="layout_class">
                            <option value="" <?= ($editTable=='achieve_press' && $editData['layout_class']=='')?'selected':'' ?>>Normal (1x1)</option>
                            <option value="large" <?= ($editTable=='achieve_press' && $editData['layout_class']=='large')?'selected':'' ?>>Large Square (2x2)</option>
                            <option value="wide" <?= ($editTable=='achieve_press' && $editData['layout_class']=='wide')?'selected':'' ?>>Wide Landscape (2x1)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" name="img_file" <?= ($editTable=='achieve_press')?'':'required' ?>>
                    </div>
                </div>
                <button type="submit" class="btn <?= ($editTable=='achieve_press')?'btn-update':'btn-add' ?>">
                    <?= ($editTable=='achieve_press')?'Update Press Item':'Save Press Item' ?>
                </button>
                <?php if($editTable=='achieve_press') echo "<a href='achievements.php#press' class='btn btn-cancel'>Cancel</a>"; ?>
            </form>

            <div class="image-grid" style="grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));">
                <?php $res=$conn->query("SELECT * FROM achieve_press"); while($row=$res->fetch_assoc()){ ?>
                    <div class="image-tile">
                        <img src="../<?= $row['image_path'] ?>" class="tile-img" style="height:100px;" onclick="viewImage('../<?= $row['image_path'] ?>')">
                        <div class="tile-content"><b><?= $row['tag'] ?></b></div>
                        <div class="tile-actions">
                            <a href="?edit=<?= $row['id'] ?>&table=achieve_press&anchor=press" class="btn-icon btn-edit-sm"><i class="fa-solid fa-pen"></i></a>
                            <a href="?delete=<?= $row['id'] ?>&table=achieve_press" class="btn-icon btn-del-sm" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="card-header"><h3 class="card-title">8. Footer CTA</h3></div>
            <form method="post">
                <input type="hidden" name="update_text" value="1">
                <div class="form-group"><label>Title</label><input type="text" name="achieve_cta_title" value="<?= getSet($conn, 'achieve_cta_title') ?>"></div>
                <div class="form-group"><label>Description</label><input type="text" name="achieve_cta_desc" value="<?= getSet($conn, 'achieve_cta_desc') ?>"></div>
                <button type="submit" class="btn btn-primary">Update CTA</button>
            </form>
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