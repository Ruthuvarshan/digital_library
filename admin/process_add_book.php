<?php
// process_add_book.php - Handles the AJAX submission of new books

// Include auth functions and database connection
require_once "../includes/auth.php";
require_once "../includes/db.php";

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    // Set no-cache headers
    setNoCacheHeaders();
    
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required.'
    ]);
    exit();
}

// Set response header
header('Content-Type: application/json');

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'book' => null
];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $publicationYear = !empty($_POST['publication_year']) ? intval($_POST['publication_year']) : null;
    $publisher = trim($_POST['publisher'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $pageCount = !empty($_POST['page_count']) ? intval($_POST['page_count']) : null;
    $status = $_POST['status'] ?? 'available';
    $totalCopies = intval($_POST['total_copies'] ?? 1);
    
    // Validate input
    if (empty($title) || empty($author)) {
        $response['message'] = "Book title and author are required.";
        echo json_encode($response);
        exit();
    } elseif (!empty($publicationYear) && ($publicationYear < 1000 || $publicationYear > date('Y'))) {
        $response['message'] = "Please enter a valid publication year.";
        echo json_encode($response);
        exit();
    } elseif (!empty($pageCount) && $pageCount <= 0) {
        $response['message'] = "Please enter a valid page count.";
        echo json_encode($response);
        exit();
    } elseif ($totalCopies <= 0) {
        $response['message'] = "Total copies must be at least 1.";
        echo json_encode($response);
        exit();
    }
    
    // Process cover image upload
    $coverImagePath = '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "../uploads/covers/";
        
        // Create directory if it doesn't exist
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        // Generate unique filename
        $fileExtension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('cover_') . '.' . $fileExtension;
        $targetFilePath = $targetDir . $fileName;
        
        // Allowed file types
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Validate file type
        if (!in_array(strtolower($fileExtension), $allowedTypes)) {
            $response['message'] = "Only JPG, JPEG, PNG, and GIF files are allowed for cover images.";
            echo json_encode($response);
            exit();
        } elseif ($_FILES['cover_image']['size'] > 2097152) { // 2 MB
            $response['message'] = "Cover image size should not exceed 2MB.";
            echo json_encode($response);
            exit();
        } elseif (move_uploaded_file($_FILES['cover_image']['tmp_name'], $targetFilePath)) {
            $coverImagePath = 'uploads/covers/' . $fileName;
        } else {
            $response['message'] = "Failed to upload cover image. Please try again.";
            echo json_encode($response);
            exit();
        }
    }
    
    // Process ebook file upload
    $filePath = '';
    if (isset($_FILES['ebook_file']) && $_FILES['ebook_file']['error'] === UPLOAD_ERR_OK) {
        $targetDir = "../uploads/ebooks/";
        
        // Create directory if it doesn't exist
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        // Generate unique filename
        $fileExtension = pathinfo($_FILES['ebook_file']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('ebook_') . '.' . $fileExtension;
        $targetFilePath = $targetDir . $fileName;
        
        // Allowed file types
        $allowedTypes = ['pdf', 'epub', 'mobi', 'txt'];
        
        // Validate file type
        if (!in_array(strtolower($fileExtension), $allowedTypes)) {
            $response['message'] = "Only PDF, EPUB, MOBI, and TXT files are allowed for ebooks.";
            echo json_encode($response);
            exit();
        } elseif ($_FILES['ebook_file']['size'] > 10485760) { // 10 MB
            $response['message'] = "Ebook file size should not exceed 10MB.";
            echo json_encode($response);
            exit();
        } elseif (move_uploaded_file($_FILES['ebook_file']['tmp_name'], $targetFilePath)) {
            $filePath = 'uploads/ebooks/' . $fileName;
        } else {
            $response['message'] = "Failed to upload ebook file. Please try again.";
            echo json_encode($response);
            exit();
        }
    }
    
    // Get current timestamp for added_date
    $currentDate = date('Y-m-d H:i:s');
    
    // Insert book into database
    $sql = "INSERT INTO ebooks (title, author, description, category_id, file_path, 
                              cover_image, publication_year, publisher, isbn, 
                              page_count, status, total_copies, available_copies, added_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssisssiiss", 
        $title, 
        $author, 
        $description, 
        $categoryId, 
        $filePath, 
        $coverImagePath, 
        $publicationYear, 
        $publisher, 
        $isbn, 
        $pageCount, 
        $status, 
        $totalCopies, 
        $totalCopies,
        $currentDate
    );
    
    if ($stmt->execute()) {
        // Get the inserted book ID
        $bookId = $stmt->insert_id;
        
        // Get the category name for the response
        $categoryName = '';
        if (!empty($categoryId)) {
            $categoryQuery = "SELECT name FROM categories WHERE category_id = ?";
            $categoryStmt = $conn->prepare($categoryQuery);
            $categoryStmt->bind_param("i", $categoryId);
            $categoryStmt->execute();
            $categoryResult = $categoryStmt->get_result();
            if ($categoryRow = $categoryResult->fetch_assoc()) {
                $categoryName = $categoryRow['name'];
            }
        }
        
        // Prepare successful response
        $response['success'] = true;
        $response['message'] = "Book added successfully!";
        $response['book'] = [
            'book_id' => $bookId,
            'title' => $title,
            'author' => $author,
            'description' => $description,
            'category_id' => $categoryId,
            'category_name' => $categoryName,
            'file_path' => $filePath,
            'cover_image' => $coverImagePath,
            'publication_year' => $publicationYear,
            'publisher' => $publisher,
            'isbn' => $isbn,
            'page_count' => $pageCount,
            'status' => $status,
            'total_copies' => $totalCopies,
            'available_copies' => $totalCopies,
            'added_date' => $currentDate
        ];
    } else {
        $response['message'] = "Error adding book: " . $conn->error;
    }
}

// Return JSON response
echo json_encode($response);
?>
