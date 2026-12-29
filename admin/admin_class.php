<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', '0');

class Action
{
    private $db;

    public function __construct()
    {
        ob_start();
        include 'db_connect.php';
        $this->db = $conn;
    }

    public function __destruct()
    {
        if ($this->db) {
            $this->db->close();
        }
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
    }

    public function login()
    {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $qry = $this->db->execute(
            'SELECT * FROM users WHERE username = ? AND password = ?',
            [$username, $password]
        );
        if ($qry && $qry->num_rows > 0) {
            $row = $qry->fetch_array();
            if ($row) {
                foreach ($row as $key => $value) {
                    if ($key !== 'passwors' && !is_numeric($key)) {
                        $_SESSION['login_' . $key] = $value;
                    }
                }
            }
            return 1;
        }
        return 3;
    }

    public function login2()
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $qry = $this->db->execute(
            'SELECT * FROM users WHERE username = ? AND password = ?',
            [$email, md5($password)]
        );
        if ($qry && $qry->num_rows > 0) {
            $row = $qry->fetch_array();
            if ($row) {
                foreach ($row as $key => $value) {
                    if ($key !== 'passwors' && !is_numeric($key)) {
                        $_SESSION['login_' . $key] = $value;
                    }
                }
            }
            return 1;
        }
        return 3;
    }

    public function logout()
    {
        session_destroy();
        foreach ($_SESSION as $key => $value) {
            unset($_SESSION[$key]);
        }
        header('location:login.php');
        exit;
    }

    public function logout2()
    {
        session_destroy();
        foreach ($_SESSION as $key => $value) {
            unset($_SESSION[$key]);
        }
        header('location:../index.php');
        exit;
    }

    public function save_user()
    {
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $type = (int)($_POST['type'] ?? 2);

        if (empty($id)) {
            $save = $this->db->execute(
                'INSERT INTO users (name, username, password, type) VALUES (?, ?, ?, ?)',
                [$name, $username, $password, $type]
            );
        } else {
            $save = $this->db->execute(
                'UPDATE users SET name = ?, username = ?, password = ?, type = ? WHERE id = ?',
                [$name, $username, $password, $type, (int)$id]
            );
        }
        if ($save) {
            return 1;
        }
    }

    public function delete_user()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            return 0;
        }
        $delete = $this->db->execute('DELETE FROM users WHERE id = ?', [$id]);
        if ($delete) {
            return 1;
        }
    }

    public function signup()
    {
        $name = $_POST['name'] ?? '';
        $contact = $_POST['contact'] ?? '';
        $address = $_POST['address'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $hashed = md5($password);

        $chkQry = $this->db->execute('SELECT id FROM users WHERE username = ?', [$email]);
        if ($chkQry && $chkQry->num_rows > 0) {
            return 2;
        }

        $save = $this->db->execute(
            'INSERT INTO users (name, contact, address, username, password, type) VALUES (?, ?, ?, ?, ?, 3)',
            [$name, $contact, $address, $email, $hashed]
        );
        if ($save) {
            $qry = $this->db->execute(
                'SELECT * FROM users WHERE username = ? AND password = ?',
                [$email, $hashed]
            );
            if ($qry && $qry->num_rows > 0) {
                $row = $qry->fetch_array();
                if ($row) {
                    foreach ($row as $key => $value) {
                        if ($key !== 'passwors' && !is_numeric($key)) {
                            $_SESSION['login_' . $key] = $value;
                        }
                    }
                }
            }
            return 1;
        }
    }

    public function save_settings()
    {
        $name = str_replace("'", '&#x2019;', $_POST['name'] ?? '');
        $email = $_POST['email'] ?? '';
        $contact = $_POST['contact'] ?? '';
        $about = htmlentities(str_replace("'", '&#x2019;', $_POST['about'] ?? ''));

        $coverImg = null;
        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $imgDir = __DIR__ . '/assets/img/';
            if (!is_dir($imgDir)) {
                mkdir($imgDir, 0775, true);
            }
            $fname = strtotime(date('y-m-d H:i')) . '_' . basename($_FILES['img']['name']);
            if (move_uploaded_file($_FILES['img']['tmp_name'], $imgDir . $fname)) {
                $coverImg = $fname;
            }
        }

        $chk = $this->db->query('SELECT id FROM system_settings LIMIT 1');
        if ($chk && $chk->num_rows > 0) {
            if ($coverImg !== null) {
                $save = $this->db->execute(
                    'UPDATE system_settings SET name = ?, email = ?, contact = ?, about_content = ?, cover_img = ?',
                    [$name, $email, $contact, $about, $coverImg]
                );
            } else {
                $save = $this->db->execute(
                    'UPDATE system_settings SET name = ?, email = ?, contact = ?, about_content = ?',
                    [$name, $email, $contact, $about]
                );
            }
        } else {
            $save = $this->db->execute(
                'INSERT INTO system_settings (name, email, contact, about_content, cover_img) VALUES (?, ?, ?, ?, ?)',
                [$name, $email, $contact, $about, $coverImg ?? '']
            );
        }

        if ($save) {
            $res = $this->db->query('SELECT * FROM system_settings LIMIT 1');
            $query = $res ? $res->fetch_array() : null;
            if ($query) {
                foreach ($query as $key => $value) {
                    if (!is_numeric($key)) {
                        $_SESSION['setting_' . $key] = $value;
                    }
                }
            }
            return 1;
        }
    }

    public function save_recruitment_status()
    {
        $id = $_POST['id'] ?? '';
        $statusLabel = $_POST['status_label'] ?? '';
        if (empty($id)) {
            $save = $this->db->execute(
                'INSERT INTO recruitment_status (status_label) VALUES (?)',
                [$statusLabel]
            );
        } else {
            $save = $this->db->execute(
                'UPDATE recruitment_status SET status_label = ? WHERE id = ?',
                [$statusLabel, (int)$id]
            );
        }
        if ($save) {
            return 1;
        }
    }

    public function delete_recruitment_status()
    {
        $id = (int)($_POST['id'] ?? 0);
        $delete = $this->db->execute('UPDATE recruitment_status SET status = 0 WHERE id = ?', [$id]);
        if ($delete) {
            return 1;
        }
    }

    public function save_vacancy()
    {
        $id = $_POST['id'] ?? '';
        $position = $_POST['position'] ?? '';
        $availability = (int)($_POST['availability'] ?? 0);
        $description = htmlentities(str_replace("'", '&#x2019;', $_POST['description'] ?? ''));
        $hasStatus = isset($_POST['status']);
        $status = $hasStatus ? (int)$_POST['status'] : 1;

        if (empty($id)) {
            $save = $this->db->execute(
                'INSERT INTO vacancy (position, availability, description, status) VALUES (?, ?, ?, ?)',
                [$position, $availability, $description, $status]
            );
        } else {
            if ($hasStatus) {
                $save = $this->db->execute(
                    'UPDATE vacancy SET position = ?, availability = ?, description = ?, status = ? WHERE id = ?',
                    [$position, $availability, $description, $status, (int)$id]
                );
            } else {
                $save = $this->db->execute(
                    'UPDATE vacancy SET position = ?, availability = ?, description = ? WHERE id = ?',
                    [$position, $availability, $description, (int)$id]
                );
            }
        }
        if ($save) {
            return 1;
        }
    }

    public function delete_vacancy()
    {
        $id = (int)($_POST['id'] ?? 0);
        $delete = $this->db->execute('DELETE FROM vacancy WHERE id = ?', [$id]);
        if ($delete) {
            return 1;
        }
    }

    public function save_application()
    {
        $id = $_POST['id'] ?? '';
        $lastname = $_POST['lastname'] ?? '';
        $firstname = $_POST['firstname'] ?? '';
        $middlename = $_POST['middlename'] ?? '';
        $address = $_POST['address'] ?? '';
        $contact = $_POST['contact'] ?? '';
        $email = $_POST['email'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $coverLetter = htmlentities(str_replace("'", '&#x2019;', $_POST['cover_letter'] ?? ''));
        $positionId = (int)($_POST['position_id'] ?? 0);
        $hasStatus = isset($_POST['status']);
        $processId = $hasStatus ? (int)$_POST['status'] : 0;

        $resumePath = null;
        if (isset($_FILES['resume']) && !empty($_FILES['resume']['tmp_name'])) {
            $resumeDir = __DIR__ . '/assets/resume/';
            if (!is_dir($resumeDir)) {
                mkdir($resumeDir, 0775, true);
            }
            $fname = strtotime(date('y-m-d H:i')) . '_' . basename($_FILES['resume']['name']);
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $resumeDir . $fname)) {
                $resumePath = $fname;
            }
        }

        if (empty($id)) {
            $save = $this->db->execute(
                'INSERT INTO application (lastname, firstname, middlename, address, contact, email, gender, cover_letter, position_id, process_id, resume_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$lastname, $firstname, $middlename, $address, $contact, $email, $gender, $coverLetter, $positionId, $processId, $resumePath ?? '']
            );
        } else {
            $fields = [
                'lastname = ?',
                'firstname = ?',
                'middlename = ?',
                'address = ?',
                'contact = ?',
                'email = ?',
                'gender = ?',
                'cover_letter = ?',
                'position_id = ?',
            ];
            $params = [
                $lastname,
                $firstname,
                $middlename,
                $address,
                $contact,
                $email,
                $gender,
                $coverLetter,
                $positionId,
            ];
            if ($hasStatus) {
                $fields[] = 'process_id = ?';
                $params[] = $processId;
            }
            if ($resumePath !== null) {
                $fields[] = 'resume_path = ?';
                $params[] = $resumePath;
            }
            $params[] = (int)$id;
            $sql = 'UPDATE application SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $save = $this->db->execute($sql, $params);
        }

        if ($save) {
            return 1;
        }
    }

    public function delete_application()
    {
        $id = (int)($_POST['id'] ?? 0);
        $delete = $this->db->execute('DELETE FROM application WHERE id = ?', [$id]);
        if ($delete) {
            return 1;
        }
    }
}
