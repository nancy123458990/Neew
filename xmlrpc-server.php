<?php
require_once 'Database.php';

function clientes_listar($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->query("SELECT * FROM clientes ORDER BY id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function clientes_crear($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "INSERT INTO clientes (nombre, correo) VALUES (:nombre, :correo) RETURNING *";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['nombre' => $params[0], 'correo' => $params[1]]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function clientes_actualizar($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "UPDATE clientes SET nombre = :nombre, correo = :correo WHERE id = :id RETURNING *";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        'id' => $params[0],
        'nombre' => $params[1],
        'correo' => $params[2]
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function clientes_eliminar($params) {
    $db = new Database();
    $conn = $db->getConnection();
    $sql = "DELETE FROM clientes WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $params[0]]);
    return "Cliente con ID " . $params[0] . " eliminado";
}

function build_response_xml($result) {
    $xml = "<?xml version=\"1.0\"?><methodResponse><params><param><value>";

    if (is_string($result)) {
        $xml .= "<string>$result</string>";
    } elseif (is_array($result)) {
        if (isset($result[0])) {
            $xml .= "<array><data>";
            foreach ($result as $row) {
                $xml .= "<value><struct>";
                foreach ($row as $key => $value) {
                    $xml .= "<member><name>$key</name><value><string>$value</string></value></member>";
                }
                $xml .= "</struct></value>";
            }
            $xml .= "</data></array>";
        } else {
            $xml .= "<struct>";
            foreach ($result as $key => $value) {
                $xml .= "<member><name>$key</name><value><string>$value</string></value></member>";
            }
            $xml .= "</struct>";
        }
    }
    
    $xml .= "</value></param></params></methodResponse>";
    return $xml;
}

function build_error_xml($message) {
    return "<?xml version=\"1.0\"?><methodResponse><fault><value><struct>" .
           "<member><name>faultCode</name><value><int>-32601</int></value></member>" .
           "<member><name>faultString</name><value><string>$message</string></value></member>" .
           "</struct></value></fault></methodResponse>";
}

header('Content-Type: text/xml');
$raw_body = file_get_contents('php://input');

try {
    $xml = new SimpleXMLElement($raw_body);
    $method = (string)$xml->methodName;
    
    $callable_methods = [
        'clientes.listar' => 'clientes_listar',
        'clientes.crear' => 'clientes_crear',
        'clientes.actualizar' => 'clientes_actualizar',
        'clientes.eliminar' => 'clientes_eliminar'
    ];

    if (is_callable($callable_methods[$method])) {
        $params = [];
        foreach ($xml->params->param as $param) {
            $value_node = $param->value->children()[0];
            $params[] = (string)$value_node; 
        }

        $result = $callable_methods[$method]($params);
        echo build_response_xml($result);

    } else {
        echo build_error_xml("Method not found: $method");
    }
} catch (Exception $e) {
    echo build_error_xml($e->getMessage());
}
?>
