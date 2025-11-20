<?php
session_start();

// Si no hay sesión → login
if (!isset($_SESSION["usuario"], $_SESSION["rol"])) {
    header("Location: login.php");
    exit;
}

// Si el rol NO es admin → mándalo a la versión HTML (solo vista)
if ($_SESSION["rol"] !== "admin") {
    header("Location: servicios.html"); // si es otra página, cámbiala aquí
    exit;
}

// A partir de aquí va TODO el código que ya tenías en servicios.php
?>


<?php
session_start();

// si no hay sesión, mandar a login
if (!isset($_SESSION["usuario"], $_SESSION["rol"])) {
    header("Location: login.php");
    exit;
}

// si es personal, que use la versión HTML
if ($_SESSION["rol"] !== "admin") {
    header("Location: servicios.html");
    exit;
}

// a partir de aquí va TODO tu código actual de servicios.php
?>

require "fpdf/fpdf.php";

$mysqli = new mysqli("192.168.56.10", "root", "rootpass", "mantenimiento", 3306);

$servicio_id = $_POST["servicio_id"];
$cliente = $_POST["cliente"];
$ruc = $_POST["ruc"];
$monto = $_POST["monto"];

// Guardar FACTURA en MySQL
$stmt = $mysqli->prepare("INSERT INTO facturas (servicio_id, cliente, ruc, monto) VALUES (?,?,?,?)");
$stmt->bind_param("isss", $servicio_id, $cliente, $ruc, $monto);
$stmt->execute();

// Obtener ID de factura
$id_factura = $mysqli->insert_id;

// Crear PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont("Arial","B",16);
$pdf->Cell(0,10,"Factura NIBARRA",0,1,"C");
$pdf->SetFont("Arial","",12);
$pdf->Ln(5);

$pdf->Cell(0,10,"Factura #: $id_factura",0,1);
$pdf->Cell(0,10,"Servicio ID: $servicio_id",0,1);
$pdf->Cell(0,10,"Cliente: $cliente",0,1);
$pdf->Cell(0,10,"RUC/Cedula: $ruc",0,1);
$pdf->Cell(0,10,"Monto \$".$monto,0,1);

$pdf->Output("I","factura_$id_factura.pdf");
?>