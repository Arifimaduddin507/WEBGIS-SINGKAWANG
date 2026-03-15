<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
echo file_get_contents('https://api.bmkg.go.id/cuaca/wilayah.json');