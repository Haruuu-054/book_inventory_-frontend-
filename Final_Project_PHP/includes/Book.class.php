<?php
require_once 'dbh_inc.php';

class Book extends Database {
    
    // Get all books
    public function getAllBooks($category = null, $search = null, $available_only = false) {
        $sql = "SELECT b.*, c.category_name, p.publisher_name,
                GROUP_CONCAT(CONCAT(a.first_name, ' ', a.last_name) SEPARATOR ', ') as authors
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.category_id
                LEFT JOIN publishers p ON b.publisher_id = p.publisher_id
                LEFT JOIN book_authors ba ON b.book_id = ba.book_id
                LEFT JOIN authors a ON ba.author_id = a.author_id
                WHERE 1=1";
        
        $params = [];

        if ($category) {
            $sql .= " AND b.category_id = :category";
            $params['category'] = $category;
        }

        if ($search) {
            $sql .= " AND (b.title LIKE :search OR b.isbn LIKE :search OR b.description LIKE :search)";
            $params['search'] = "%$search%";
        }

        if ($available_only) {
            $sql .= " AND b.available_copies > 0";
        }

        $sql .= " GROUP BY b.book_id ORDER BY b.title";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Get book by ID
    public function getBookById($book_id) {
        $sql = "SELECT b.*, c.category_name, p.publisher_name,
                GROUP_CONCAT(CONCAT(a.first_name, ' ', a.last_name) SEPARATOR ', ') as authors
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.category_id
                LEFT JOIN publishers p ON b.publisher_id = p.publisher_id
                LEFT JOIN book_authors ba ON b.book_id = ba.book_id
                LEFT JOIN authors a ON ba.author_id = a.author_id
                WHERE b.book_id = :book_id
                GROUP BY b.book_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['book_id' => $book_id]);
        return $stmt->fetch();
    }

    // Create book
    public function createBook($data, $author_ids = []) {
        try {
            $this->conn->beginTransaction();

            $sql = "INSERT INTO books (isbn, isbn13, title, subtitle, edition, publication_year,
                    language, pages, publisher_id, description, cover_image, category_id,
                    course_related, dewey_decimal, call_number, total_copies, available_copies)
                    VALUES (:isbn, :isbn13, :title, :subtitle, :edition, :publication_year,
                    :language, :pages, :publisher_id, :description, :cover_image, :category_id,
                    :course_related, :dewey_decimal, :call_number, :total_copies, :available_copies)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                'isbn' => $data['isbn'] ?? null,
                'isbn13' => $data['isbn13'] ?? null,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'edition' => $data['edition'] ?? null,
                'publication_year' => $data['publication_year'] ?? null,
                'language' => $data['language'] ?? 'English',
                'pages' => $data['pages'] ?? null,
                'publisher_id' => $data['publisher_id'] ?? null,
                'description' => $data['description'] ?? null,
                'cover_image' => $data['cover_image'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'course_related' => $data['course_related'] ?? null,
                'dewey_decimal' => $data['dewey_decimal'] ?? null,
                'call_number' => $data['call_number'] ?? null,
                'total_copies' => $data['total_copies'] ?? 0,
                'available_copies' => $data['total_copies'] ?? 0
            ]);

            $book_id = $this->conn->lastInsertId();

            // Add authors
            if (!empty($author_ids)) {
                $authorSql = "INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)";
                $authorStmt = $this->conn->prepare($authorSql);
                
                foreach ($author_ids as $author_id) {
                    $authorStmt->execute([
                        'book_id' => $book_id,
                        'author_id' => $author_id
                    ]);
                }
            }

            $this->conn->commit();
            return $book_id;

        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    // Update book
    public function updateBook($book_id, $data, $author_ids = null) {
        try {
            $this->conn->beginTransaction();

            $sql = "UPDATE books SET 
                    isbn = :isbn,
                    isbn13 = :isbn13,
                    title = :title,
                    subtitle = :subtitle,
                    edition = :edition,
                    publication_year = :publication_year,
                    language = :language,
                    pages = :pages,
                    publisher_id = :publisher_id,
                    description = :description,
                    cover_image = :cover_image,
                    category_id = :category_id,
                    course_related = :course_related,
                    dewey_decimal = :dewey_decimal,
                    call_number = :call_number,
                    total_copies = :total_copies
                    WHERE book_id = :book_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                'isbn' => $data['isbn'] ?? null,
                'isbn13' => $data['isbn13'] ?? null,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'edition' => $data['edition'] ?? null,
                'publication_year' => $data['publication_year'] ?? null,
                'language' => $data['language'] ?? 'English',
                'pages' => $data['pages'] ?? null,
                'publisher_id' => $data['publisher_id'] ?? null,
                'description' => $data['description'] ?? null,
                'cover_image' => $data['cover_image'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'course_related' => $data['course_related'] ?? null,
                'dewey_decimal' => $data['dewey_decimal'] ?? null,
                'call_number' => $data['call_number'] ?? null,
                'total_copies' => $data['total_copies'] ?? 0,
                'book_id' => $book_id
            ]);

            // Update authors if provided
            if ($author_ids !== null) {
                // Delete existing
                $deleteSql = "DELETE FROM book_authors WHERE book_id = :book_id";
                $deleteStmt = $this->conn->prepare($deleteSql);
                $deleteStmt->execute(['book_id' => $book_id]);

                // Add new
                if (!empty($author_ids)) {
                    $authorSql = "INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)";
                    $authorStmt = $this->conn->prepare($authorSql);
                    
                    foreach ($author_ids as $author_id) {
                        $authorStmt->execute([
                            'book_id' => $book_id,
                            'author_id' => $author_id
                        ]);
                    }
                }
            }

            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    // Delete book
    public function deleteBook($book_id) {
        $sql = "DELETE FROM books WHERE book_id = :book_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute(['book_id' => $book_id]);
    }

    // Get all categories
    public function getAllCategories() {
        $sql = "SELECT * FROM categories ORDER BY category_name";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    // Get all publishers
    public function getAllPublishers() {
        $sql = "SELECT * FROM publishers ORDER BY publisher_name";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    // Get all authors
    public function getAllAuthors() {
        $sql = "SELECT * FROM authors ORDER BY last_name, first_name";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    // Get book authors
    public function getBookAuthors($book_id) {
        $sql = "SELECT a.author_id 
                FROM book_authors ba
                JOIN authors a ON ba.author_id = a.author_id
                WHERE ba.book_id = :book_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['book_id' => $book_id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
?>