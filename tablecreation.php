<?php
include("database/includes/config.php");
// SQL to create a table
// $sql = "CREATE TABLE l_resource (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,
   

//     qeb_quantity INT(50) NULL,
//     qeb_type VARCHAR(100) NULL,
//     eggdrop_quantity INT(50) NULL,
//     eggdrop_type VARCHAR(100) NULL,
//     meatch_quantity INT(50) NULL,
//     meatch_type VARCHAR(100) NULL,
//     milk_quantity INT(50) NULL,
//     milk_type VARCHAR(100) NULL,

//     cattle_fattening VARCHAR(100) NULL,
//     sheep_fattening VARCHAR(100) NULL,
//     goat_fattening VARCHAR(100) NULL,
//     chick_fish VARCHAR(100) NULL,
//     bee_colony VARCHAR(100) NULL,
    
//     eggdrop_fp VARCHAR(100) NULL,
//     qeb_fp VARCHAR(100) NULL,
//     chick_fp VARCHAR(100) NULL,
//     meat_fp VARCHAR(100) NULL,
//     milk_fp VARCHAR(100) NULL,
//     cattle_fp VARCHAR(100) NULL,
//     sheep_fp VARCHAR(100) NULL,
//     fish_fp VARCHAR(100) NULL,

//     -- Technology
//     cage_five VARCHAR(100) NULL,
//     cage_fifty VARCHAR(100) NULL,
//     cage_hundred VARCHAR(100) NULL,
//     modern_hive VARCHAR(100) NULL,
//     transition_hive VARCHAR(100) NULL,
//     em_technology VARCHAR(100) NULL,
//     aquaculture VARCHAR(100) NULL,
//     hydroponic VARCHAR(100) NULL,
//     resource_obtained VARCHAR(100) NULL,
//     resource_place VARCHAR(100) NULL,
//     resource_distributed_date VARCHAR(100) NULL,

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

$sql = "CREATE TABLE l_insemination (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NULL,
    registered_status VARCHAR(100) NULL,
    member_id  VARCHAR(11),

    cow_name varchar(100) NULL,
    cow_breed VARCHAR(100) NULL,
    last_caving_date varchar(50) NULL,
    last_caving_sex VARCHAR(50) NULL,

    ins_1rd_date varchar(50) NULL,
    ins_1rd_bull INT(50) NULL,

    ins_2rd_date varchar(50) NULL,
    ins_2rd_bull INT(50) NULL,

    ins_3rd_date varchar(50) NULL,
    ins_3rd_bull INT(50) NULL,

    semen_type varchar(50) NULL,
    aic_no VARCHAR(100) NULL,
    ai_technician VARCHAR(100) NULL,
    
    subcity_id INT(11),
    woreda_id INT(11),
    users_id INT(11),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";


// $sql = "CREATE TABLE L_animal_treated (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,

//     catt_quantity INT(50) NULL,
//     catt_case_type VARCHAR(250) NULL,
//     catt_drug_type VARCHAR(250) NULL,

//     sh_quantity INT(50) NULL,
//     sh_case_type VARCHAR(250) NULL,
//     sh_drug_type VARCHAR(250) NULL,

//     gt_quantity INT(50) NULL,
//     gt_case_type VARCHAR(250) NULL,
//     gt_drug_type VARCHAR(250) NULL,

//     hen_quantity INT(50) NULL,
//     hen_case_type VARCHAR(250) NULL,
//     hen_drug_type VARCHAR(250) NULL,

//     dg_quantity INT(50) NULL,
//     dg_case_type VARCHAR(250) NULL,
//     dg_drug_type VARCHAR(250) NULL,


//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

// $sql1 = "CREATE TABLE L_animal_received_vaccine (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,
    
//     catt_quantity INT(50) NULL,
//     catt_case_type VARCHAR(250) NULL,
//     catt_drug_type VARCHAR(250) NULL,

//     sh_quantity INT(50) NULL,
//     sh_case_type VARCHAR(250) NULL,
//     sh_drug_type VARCHAR(250) NULL,

//     gt_quantity INT(50) NULL,
//     gt_case_type VARCHAR(250) NULL,
//     gt_drug_type VARCHAR(250) NULL,

//     hen_quantity INT(50) NULL,
//     hen_case_type VARCHAR(250) NULL,
//     hen_drug_type VARCHAR(250) NULL,

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

// $sql2 = "CREATE TABLE L_dog_received_vaccine (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,

//     owners_dg_quantity INT(50) NULL,
//     owners_vaccine_type VARCHAR(250) NULL,

//     street_dg_quantity INT(50) NULL,
//     street_vaccine_type VARCHAR(250) NULL,

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";



// $sql3 = "CREATE TABLE L_dog_eliminate (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

// $sql4 = "CREATE TABLE L_certificate_dog_registration (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,

//     domestic_quantity INT(50) NULL,
//     outsiders_quantity INT(50) NULL,

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

// $sql5 = "CREATE TABLE L_report_measles_vaccine (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     registered_status VARCHAR(100) NULL,
//     member_id  VARCHAR(11),
//     types varchar(100),
//     structure VARCHAR(50) NULL,

			

//     disease_type varchar(100) NULL,
//     species VARCHAR(50) NULL,
//     controls varchar(100) NULL,
//     prophlaxis VARCHAR(50) NULL,
    
//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
//)";
// $sql = "CREATE TABLE l_institution (
//     id INT(11) AUTO_INCREMENT PRIMARY KEY,
//     code VARCHAR(100) NULL,
//     institution_name VARCHAR(100) NULL,
//     institution_type  VARCHAR(11),
//     blocks varchar(100),
//     phones VARCHAR(50) NULL,
   

    

//     subcity_id INT(11),
//     woreda_id INT(11),
//     users_id INT(11),
//     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
// )";

// Execute query
if ($con->query($sql) === TRUE) {
    echo "Table 1 created successfully";
}
else {
    echo "Error creating table: " . $con->error;
}

$con->close();
?>
