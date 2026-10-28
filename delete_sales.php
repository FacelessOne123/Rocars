<?php
    require_once 'includes/config.php';

    if(isset($_GET['sales_id'])){
        $sales_id = $_GET['sales_id'];

        $sql = "DELETE  FROM sales WHERE sales_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $sales_id);

        if($stmt->execute()){
            header("Location: saleslistIndex.php");
        }else{
            echo "error". $stmt->error;
        }
    }





?>