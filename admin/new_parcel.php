<?php
session_start();

if (isset($_SESSION['email'])) {
  include("header.php");
  include("topbar.php");
  include("sidebar.php");
  require("../include/connection.php");

  if (isset($_POST['save_parcel']) && $_SERVER['REQUEST_METHOD'] == "POST") {
    $parcel_id = mysqli_real_escape_string($connection, $_POST["parcel_id"]);
    $sender_name = mysqli_real_escape_string($connection, $_POST["sender_name"]);
    $sender_email = mysqli_real_escape_string($connection, $_POST["sender_email"]);
    $sender_address = mysqli_real_escape_string($connection, $_POST["sender_address"]);
    $sender_contact = mysqli_real_escape_string($connection, $_POST["sender_contact"]);
    $recipient_name = mysqli_real_escape_string($connection, $_POST["recipient_name"]);
    $recipient_email = mysqli_real_escape_string($connection, $_POST["recipient_email"]);
    $recipient_address = mysqli_real_escape_string($connection, $_POST["recipient_address"]);
    $recipient_contact = mysqli_real_escape_string($connection, $_POST["recipient_contact"]);
    $parcel_description = mysqli_real_escape_string($connection, $_POST["parcel_description"]);
    $branch_id = mysqli_real_escape_string($connection, $_POST["branch_id"]);
    $weight = mysqli_real_escape_string($connection, $_POST["weight"]);
    $amount = mysqli_real_escape_string($connection, $_POST["amount"]);

    // Validation
    if (
      empty($sender_name) || empty($sender_email) || empty($sender_contact) || empty($sender_address) ||
      empty($recipient_name) || empty($recipient_email) || empty($recipient_contact) || empty($recipient_address) ||
      empty($parcel_description) || empty($branch_id) || empty($weight)
    ) {
      echo "<script>
        $(document).ready(function(){
          Swal.fire({title: 'Please fill all fields', icon: 'error', timer: 2000, showConfirmButton: false});
        });
      </script>";
    } elseif ($sender_email == $recipient_email || $sender_address == $recipient_address || $sender_contact == $recipient_contact) {
      echo "<script>
        $(document).ready(function(){
          Swal.fire({title: 'Sender and Recipient (email, address, contact) should not be same', icon: 'error', timer: 2000, showConfirmButton: false});
        });
      </script>";
    } elseif ($weight <= 0) {
      echo "<script>
        $(document).ready(function(){
          Swal.fire({title: 'Weight should be greater than 0', icon: 'error', timer: 2000, showConfirmButton: false});
        });
      </script>";
    } else {
      // Calculate amount (server side check)
      $amount = $weight * 500;

      // Get agent for branch
      $get_agentid = "SELECT * FROM `agent` WHERE branch_id = $branch_id LIMIT 1;";
      $result_agentid = mysqli_query($connection, $get_agentid);

      if ($result_agentid && mysqli_num_rows($result_agentid) > 0) {
        $row = mysqli_fetch_assoc($result_agentid);
        $agent_id = $row["id"];

        $tracking_id = time() . mt_rand(0, 9);
        $insert = "INSERT INTO `parcel`
        (`tracking_id`, `sender_name`, `sender_email`, `sender_address`, `sender_contact`,
         `recipient_name`, `recipient_email`, `recipient_address`, `recipient_contact`,
         `parcel_description`, `branch_id`, `agent_id`, `weight`, `amount`)
        VALUES
        ('$tracking_id','$sender_name','$sender_email','$sender_address','$sender_contact',
         '$recipient_name','$recipient_email','$recipient_address','$recipient_contact',
         '$parcel_description','$branch_id','$agent_id','$weight','$amount');";

        $result = mysqli_query($connection, $insert);

        if ($result) {
          $lastInsertedId = mysqli_insert_id($connection);
          $parcel_status = 1;
          $insert_parcelstatus = "INSERT INTO `parcel_tracks`(`parcel_id`, `parcel_status`) VALUES ('$lastInsertedId','$parcel_status')";
          $result_parcelstatus = mysqli_query($connection, $insert_parcelstatus);

          if ($result_parcelstatus) {
            echo "<script>
              $(document).ready(function(){
                Swal.fire({title: 'Courier Created Successfully', icon: 'success', timer: 2000, showConfirmButton: false})
                .then(() => {
                  window.location.href = 'sendmail.php?parcel_id=$lastInsertedId&sender_name=$sender_name&sender_email=$sender_email&tracking_id=$tracking_id&parcel_status=$parcel_status';
                });
              });
            </script>";
          }
        } else {
          echo "<script>
            $(document).ready(function(){
              Swal.fire({title: 'Insert Failed: " . mysqli_error($connection) . "', icon: 'error'});
            });
          </script>";
        }
      } else {
        echo "<script>
          $(document).ready(function(){
            Swal.fire({title: 'No agent found in this branch', icon: 'error', timer: 2000, showConfirmButton: false});
          });
        </script>";
      }
    }
  }
?>
<head>
  <title>New Parcel - Express Delivery</title>
</head>

<style>
  label { font-weight: bold; }
  .btn-primary,.btn-success { color: #fff !important; background-color: #f75234ff !important; border-color: #f75234ff !important; }
  .btn-primary:hover,.btn-success:hover { background-color: #e5482b !important; border-color: #e5482b !important; }
  input:focus,select:focus { box-shadow: #f75234ff 0px 2px 16px 0px !important; outline: none !important; }
</style>

<main id="main" class="main">
  <section class="p-5" style="background-color:white; border-top:4px solid #f75234ff; border-radius:5px; box-shadow:0px 5px 15px rgba(0,0,0,0.35);">
    <div class="pagetitle">
      <h1>New Parcel</h1>
      <!-- <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.html">Home</a></li>
          <li class="breadcrumb-item">Parcel</li>
          <li class="breadcrumb-item active">Add New</li>
        </ol>
      </nav> -->
      <hr>
    </div>

    <section class="section my-5">
      <form class="row g-3" method="post">
        <input type="hidden" name="parcel_id" value="">

        <!-- Sender -->
        <div class="col-md-6 my-2 pe-5">
          <h4>Sender Information</h4>
          <label class="form-label">Name</label>
          <input type="text" name="sender_name" class="form-control mb-3">
          <label class="form-label">Email</label>
          <input type="text" name="sender_email" class="form-control mb-3">
          <label class="form-label">Address</label>
          <input type="text" name="sender_address" class="form-control mb-3">
          <label class="form-label">Contact#</label>
          <input type="text" name="sender_contact" class="form-control mb-3">
        </div>

        <!-- Recipient -->
        <div class="col-md-6 my-2 ps-5" style="border-left:1px solid gray;">
          <h4>Recipient Information</h4>
          <label class="form-label">Name</label>
          <input type="text" name="recipient_name" class="form-control mb-3">
          <label class="form-label">Email</label>
          <input type="text" name="recipient_email" class="form-control mb-3">
          <label class="form-label">Address</label>
          <input type="text" name="recipient_address" class="form-control mb-3">
          <label class="form-label">Contact#</label>
          <input type="text" name="recipient_contact" class="form-control mb-3">
        </div>

        <hr>

        <!-- Description -->
        <div class="col-md-12 my-2">
          <label class="form-label">Parcel Description</label>
          <textarea class="form-control mb-3" name="parcel_description" rows="5" placeholder="Enter parcel description"></textarea>
        </div>

        <!-- Branch + Weight -->
        <div class="col-md-6">
          <label class="form-label">Branch Processed</label>
          <select name="branch_id" class="form-control select2">
            <option value=""></option>
            <?php
              $read = "SELECT *, concat(street,', ',city,', ',state,', ',zip_code,', ',country) as address FROM branches;";
              $result = mysqli_query($connection, $read);
              if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                  echo "<option value=".$row['id'].">".$row['branch_code']." | ".ucwords($row['address'])."</option>";
                }
              } else {
                echo "<option>No Branch Found</option>";
              }
            ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Weight (Rs. 500 Per Kg)</label>
          <input type="number" name="weight" class="form-control mb-3" placeholder="Enter Weight in Kg" id="weight">
          <p class="badge text-bg-danger bg-gradient text-light" id="alert_weight" style="display:none;">Weight should not be less than or equal to 0.</p>
        </div>

        <!-- Amount -->
        <div class="col-md-6">
          <label class="form-label">Amount (Rs)</label>
          <input type="text" name="amount" id="amount_input" class="form-control" readonly>
        </div>

        <!-- Script -->
        <script>
          let weight = document.getElementById("weight");
          let amount_input = document.getElementById("amount_input");
          let alert_weight = document.getElementById("alert_weight");

          weight.addEventListener("keyup", () => {
            let val = parseFloat(weight.value);
            if (val > 0) {
              let total = val * 500;
              amount_input.value = total;
              alert_weight.style.display = "none";
            } else {
              alert_weight.style.display = "block";
              amount_input.value = "";
            }
          });
        </script>

        <!-- Buttons -->
        <div class="d-flex w-100 justify-content-center align-items-center mt-5">
          <input type="submit" class="btn btn-success mx-2" name="save_parcel" value="Save">
          <a class="btn btn-secondary mx-2" href="parcel_list.php?status=All">Cancel</a>
        </div>
      </form>
    </section>
  </section>
</main>

<?php
  include("footer.php");
} else {
  header("location: login.php");
}
?>
