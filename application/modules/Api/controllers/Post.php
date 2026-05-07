<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Post extends MX_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Post_model');
        $this->load->library('jwt');
        $this->load->library('upload');
        
        // Secure all post endpoints
        $this->_authenticate();
    }

    private function _authenticate()
    {
        $token = $this->jwt->get_token_from_request();
        if (!$token || !$this->jwt->verify($token)) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['status' => false, 'message' => 'Unauthorized']);
            exit;
        }
    }

    public function index($id = null)
    {
        header('Content-Type: application/json');
        ob_clean();
        $method = $_SERVER['REQUEST_METHOD'];

        switch($method) {
            case 'GET':
                if ($id) {
                    $this->_get_one($id);
                } else {
                    $this->_get_all();
                }
                break;
            case 'POST':
                if ($id) {
                    $this->_update($id);
                } else {
                    $this->_create();
                }
                break;
            case 'PUT':
                $this->_update($id);
                break;
            case 'DELETE':
                $this->_delete($id);
                break;
            default:
                http_response_code(405);
                echo json_encode(['status' => false, 'message' => 'Method Not Allowed']);
                break;
        }
        exit;
    }

    private function _get_all()
    {
        $posts = $this->Post_model->get_all();
        foreach($posts as &$post) {
            $post->image_url = $post->image ? base_url('uploads/' . $post->image) : null;
        }
        echo json_encode(['status' => true, 'data' => $posts], JSON_UNESCAPED_SLASHES);
    }

    private function _get_one($id)
    {
        $post = $this->Post_model->get_by_id($id);
        if (!$post) {
            http_response_code(404);
            echo json_encode(['status' => false, 'message' => 'Post not found']);
            return;
        }
        $post->image_url = $post->image ? base_url('uploads/' . $post->image) : null;
        echo json_encode(['status' => true, 'data' => $post], JSON_UNESCAPED_SLASHES);
    }

    private function _create()
    {
        $data = [
            'title' => $this->input->post('title'),
            'author' => $this->input->post('author'),
            'article' => $this->input->post('article')
        ];

        if (empty($data['title']) || empty($data['author'])) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'Title and Author are required']);
            return;
        }

        if (!empty($_FILES['image']['name'])) {
            $upload_path = './uploads/posts/';
            if (!is_dir($upload_path)) mkdir($upload_path, 0777, true);

            $config['upload_path'] = $upload_path;
            $config['allowed_types'] = 'jpg|jpeg|png';
            $config['max_size'] = 2048;
            $config['file_name'] = time() . '_' . $_FILES['image']['name'];

            $this->upload->initialize($config);
            if ($this->upload->do_upload('image')) {
                $data['image'] = 'posts/' . $this->upload->data('file_name');
            }
        }

        $id = $this->Post_model->create($data);
        if ($id) {
            http_response_code(201);
            echo json_encode(['status' => true, 'message' => 'Post created', 'id' => $id]);
        } else {
            http_response_code(500);
            echo json_encode(['status' => false, 'message' => 'Failed to create post']);
        }
    }

    private function _update($id)
    {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'ID is required']);
            return;
        }

        $data = [
            'title' => $this->input->post('title'),
            'author' => $this->input->post('author'),
            'article' => $this->input->post('article')
        ];

        // Clean up null values (only update what is sent)
        $data = array_filter($data, function($value) { return $value !== null; });

        if (!empty($_FILES['image']['name'])) {
            $upload_path = './uploads/posts/';
            if (!is_dir($upload_path)) mkdir($upload_path, 0777, true);

            $config['upload_path'] = $upload_path;
            $config['allowed_types'] = 'jpg|jpeg|png';
            $config['max_size'] = 2048;
            $config['file_name'] = time() . '_' . $_FILES['image']['name'];

            $this->upload->initialize($config);
            if ($this->upload->do_upload('image')) {
                $data['image'] = 'posts/' . $this->upload->data('file_name');
            }
        }

        if (empty($data)) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'No data provided for update']);
            return;
        }

        if ($this->Post_model->update($id, $data)) {
            echo json_encode(['status' => true, 'message' => 'Post updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => false, 'message' => 'Update failed']);
        }
    }

    private function _delete($id)
    {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'ID is required']);
            return;
        }

        if ($this->Post_model->delete($id)) {
            echo json_encode(['status' => true, 'message' => 'Post deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => false, 'message' => 'Delete failed']);
        }
    }
}
