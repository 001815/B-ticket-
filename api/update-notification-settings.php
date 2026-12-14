<?php
require_once __DIR__ . "/bootstrap.php";
$agencyId = require_agency();

$emailBooking = isset($_POST["email_booking"]) && $_POST["email_booking"] == 1 ? 1 : 0;
$smsBooking = isset($_POST["sms_booking"]) && $_POST["sms_booking"] == 1 ? 1 : 0;
$dailyReport = isset($_POST["daily_report"]) && $_POST["daily_report"] == 1 ? 1 : 0;

$stmt = $conn->prepare("
    UPDATE agency_settings
    SET email_booking = ?, sms_booking = ?, daily_report = ?
    WHERE agency_id = ?
");
$stmt->execute([$emailBooking, $smsBooking, $dailyReport, $agencyId]);

json_response(["message" => "Notification settings updated."]);
