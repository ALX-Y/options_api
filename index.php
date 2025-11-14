<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config/Auth.php';
require_once 'models/OptionModel.php';


$auth = new Auth();
$apiKey = $auth->getApiKeyFromHeader();


if (!$auth->validateApiKey($apiKey)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Неверный или отсутствующий API-ключ'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}


$method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$script_name = $_SERVER['SCRIPT_NAME'];


$base_path = dirname($script_name);
if ($base_path !== '/' && $base_path !== '\\') {
    $path = str_replace($base_path, '', $request_uri);
} else {
    $path = $request_uri;
}
$path = trim($path, '/');
$path_parts = !empty($path) ? explode('/', $path) : [];


$optionModel = new OptionModel();


if (isset($path_parts[0]) && $path_parts[0] === 'api' && isset($path_parts[1]) && $path_parts[1] === 'options') {
    $id = isset($path_parts[2]) ? intval($path_parts[2]) : null;

    switch ($method) {
        case 'GET':
            if ($id !== null && $id > 0) {
                
                $option = $optionModel->getById($id);
                if ($option) {
                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'data' => $option
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Опция с указанным ID не найдена'
                    ], JSON_UNESCAPED_UNICODE);
                }
            } else {
                
                $options = $optionModel->getAll();
                if ($options !== false) {
                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'data' => $options,
                        'count' => count($options)
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    http_response_code(500);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Ошибка при получении опций'
                    ], JSON_UNESCAPED_UNICODE);
                }
            }
            break;

        case 'POST':
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            if ($data === null) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Неверный формат JSON'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            $name = isset($data['name']) ? trim($data['name']) : '';
            $value = isset($data['value']) ? $data['value'] : null;

            $errors = $optionModel->validate($name, $value);
            if (!empty($errors)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Ошибки валидации',
                    'errors' => $errors
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            $newId = $optionModel->create($name, $value);
            if ($newId) {
                http_response_code(201);
                $newOption = $optionModel->getById($newId);
                echo json_encode([
                    'success' => true,
                    'message' => 'Опция успешно создана',
                    'data' => $newOption
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Ошибка при создании опции'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'PUT':
            
            if ($id === null || $id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Неверный ID опции'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            
            $existingOption = $optionModel->getById($id);
            if (!$existingOption) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Опция с указанным ID не найдена'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            $data = json_decode(file_get_contents('php://input'), true);
            
            if ($data === null) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Неверный формат JSON'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            $name = isset($data['name']) ? trim($data['name']) : $existingOption['name'];
            $value = isset($data['value']) ? $data['value'] : $existingOption['value'];

            $errors = $optionModel->validate($name, $value);
            if (!empty($errors)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Ошибки валидации',
                    'errors' => $errors
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            if ($optionModel->update($id, $name, $value)) {
                http_response_code(200);
                $updatedOption = $optionModel->getById($id);
                echo json_encode([
                    'success' => true,
                    'message' => 'Опция успешно обновлена',
                    'data' => $updatedOption
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Ошибка при обновлении опции'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'DELETE':
            
            if ($id === null || $id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Неверный ID опции'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            
            $existingOption = $optionModel->getById($id);
            if (!$existingOption) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Опция с указанным ID не найдена'
                ], JSON_UNESCAPED_UNICODE);
                break;
            }

            if ($optionModel->delete($id)) {
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message' => 'Опция успешно удалена'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Ошибка при удалении опции'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Метод не разрешен'
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
} else {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Endpoint не найден'
    ], JSON_UNESCAPED_UNICODE);
}
?>

