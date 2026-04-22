<?php
session_start();
include 'ket_noi.php';

// Determine current step
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Handle shipping info submission from step 2
if ($step == 3 && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_shipping'])) {
    $_SESSION['checkout_info'] = [
        'ten' => $_POST['ten'],
        'sdt' => $_POST['sdt'],
        'dia_chi' => $_POST['dia_chi']
    ];
}

// Handle coupon logic
$discount = 0;
$coupon_code = '';
if (isset($_POST['apply_coupon'])) {
    $coupon_code = strtoupper(trim($_POST['coupon_code']));
    if ($coupon_code == 'GIAMGIA10') {
        $discount = 0.10;
        $_SESSION['coupon_discount'] = $discount;
        $_SESSION['coupon_code'] = $coupon_code;
    } else if ($coupon_code == 'PROMO20') {
        $discount = 0.20;
        $_SESSION['coupon_discount'] = $discount;
        $_SESSION['coupon_code'] = $coupon_code;
    } else {
        $_SESSION['toast_error'] = 'Mã giảm giá không hợp lệ!';
    }
}
$discount = isset($_SESSION['coupon_discount']) ? $_SESSION['coupon_discount'] : 0;
$coupon_code = isset($_SESSION['coupon_code']) ? $_SESSION['coupon_code'] : '';

// Lấy dữ liệu người dùng để điền form (Nếu đã đăng nhập)
$user_data = ['ho_ten' => '', 'dien_thoai' => '', 'dia_chi' => ''];
if (isset($_SESSION['user_id'])) {
    $id_user = $_SESSION['user_id'];
    $user_query = mysqli_query($conn, "SELECT * FROM tai_khoan WHERE id = $id_user");
    if ($user_query) {
        $user_data = mysqli_fetch_assoc($user_query);
    }
}

// Add user data to checkout info if exists and session is empty
if (!isset($_SESSION['checkout_info']) && !empty($user_data['ho_ten'])) {
    $_SESSION['checkout_info'] = [
        'ten' => $user_data['ho_ten'],
        'sdt' => $user_data['dien_thoai'],
        'dia_chi' => $user_data['dia_chi']
    ];
}

// Logic giảm số lượng
if (isset($_GET['giam_id'])) {
    $id = $_GET['giam_id'];
    if ($_SESSION['gio_hang'][$id] > 1) {
        $_SESSION['gio_hang'][$id] -= 1;
    } else {
        unset($_SESSION['gio_hang'][$id]);
    }
    header("Location: gio_hang.php?step=1"); exit();
}

// Logic tăng số lượng
if (isset($_GET['tang_id'])) {
    $id = $_GET['tang_id'];
    $sql_kho = "SELECT so_luong FROM san_pham WHERE ma_sp = $id";
    $res_kho = mysqli_query($conn, $sql_kho);
    $row_kho = mysqli_fetch_assoc($res_kho);
    
    if ($_SESSION['gio_hang'][$id] < $row_kho['so_luong']) {
        $_SESSION['gio_hang'][$id] += 1;
    } else {
        $_SESSION['toast_error'] = 'Số lượng trong kho đã đạt giới hạn!'; 
    }
    header("Location: gio_hang.php?step=1"); exit();
}

// Logic xóa
if (isset($_GET['xoa_id'])) {
    $id_xoa = $_GET['xoa_id'];
    unset($_SESSION['gio_hang'][$id_xoa]);
    if(isset($_GET['ajax'])) { 
        echo json_encode(['status'=>'success', 'msg'=>'Đã xoá!', 'cart_total'=>array_sum($_SESSION['gio_hang'] ?? [])]); 
        exit(); 
    }
    header("Location: gio_hang.php?step=1"); exit();
}

// Logic thêm sản phẩm
if (isset($_GET['them_id'])) {
    $id = $_GET['them_id'];
    $sql_kho = "SELECT so_luong FROM san_pham WHERE ma_sp = $id";
    $res_kho = mysqli_query($conn, $sql_kho);
    $row_kho = mysqli_fetch_assoc($res_kho);
    $sl_muon_them = (isset($_SESSION['gio_hang'][$id]) ? $_SESSION['gio_hang'][$id] : 0) + 1;
    if ($sl_muon_them > $row_kho['so_luong']) {
        if(isset($_GET['ajax'])) { echo json_encode(['status'=>'error', 'msg'=>'Kho không đủ hàng!']); exit(); }
        $_SESSION['toast_error'] = 'Kho không đủ hàng!';
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        header("Location: " . $referer);
        exit();
    } else {
        $_SESSION['gio_hang'][$id] = $sl_muon_them;
    }
    
    if (isset($_GET['kieu']) && $_GET['kieu'] == 'them') {
        if(isset($_GET['ajax'])) { echo json_encode(['status'=>'success', 'msg'=>'Đã thêm!', 'cart_total'=>array_sum($_SESSION['gio_hang'])]); exit(); }
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        $_SESSION['toast_success'] = 'Đã thêm sản phẩm vào giỏ hàng thành công!';
        header("Location: " . $referer);
    } else {
        header("Location: gio_hang.php?step=1");
    }
    exit();
}

$tong_cong = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng & Thanh toán</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f4f4; margin: 0; }
        .main-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .checkout-steps { display: flex; justify-content: center; margin-bottom: 40px; gap: 50px; }
        .step { display: flex; align-items: center; gap: 10px; color: #999; font-weight: bold; }
        .step.active { color: #000; border-bottom: 2px solid #000; padding-bottom: 5px; }
        .step-num { width: 25px; height: 25px; background: #999; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .step.active .step-num { background: #000; }
        
        .content-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table th { text-align: left; padding: 15px 0; border-bottom: 2px solid #eee; }
        .summary-table td { padding: 20px 0; border-bottom: 1px solid #f9f9f9; }
        .prod-img { width: 60px; height: 80px; object-fit: cover; border-radius: 4px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; }
        
        .btn-action { background: #000; color: white; padding: 15px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; }
        .btn-secondary { background: #eee; color: #333; }
        
        .final-price { font-size: 24px; font-weight: bold; color: #e74c3c; }
        .price-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .coupon-box { margin-top: 20px; padding: 20px; background: #f9f9f9; border-radius: 4px; display: flex; gap: 10px; }
        .coupon-box input { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .coupon-box button { background: #333; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include 'menu.php'; ?>
    
    <div class="main-container">
        <!-- Progress Steps -->
        <div class="checkout-steps">
            <div class="step <?php echo $step == 1 ? 'active' : ''; ?>">
                <span class="step-num">1</span> Giỏ hàng
            </div>
            <div class="step <?php echo $step == 2 ? 'active' : ''; ?>">
                <span class="step-num">2</span> Thông tin giao hàng
            </div>
            <div class="step <?php echo $step == 3 ? 'active' : ''; ?>">
                <span class="step-num">3</span> Thanh toán & Tổng kết
            </div>
        </div>

        <?php if (!empty($_SESSION['gio_hang'])): ?>
            
            <!-- STEP 1: VIEW CART -->
            <?php if ($step == 1): ?>
                <div class="content-box">
                    <h3>Giỏ hàng của bạn</h3>
                    <table class="summary-table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Số lượng</th>
                                <th style="text-align: right;">Thành tiền</th>
                                <th></th>
                            </tr>
                        </thead>
                        <?php foreach ($_SESSION['gio_hang'] as $id_sp => $so_luong): 
                            $res = mysqli_query($conn, "SELECT * FROM san_pham WHERE ma_sp = $id_sp");
                            $row = mysqli_fetch_assoc($res);
                            $thanh_tien = $row['gia_ban'] * $so_luong; $tong_cong += $thanh_tien; ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="images/<?php echo $row['hinh_anh']; ?>" class="prod-img">
                                    <div>
                                        <div style="font-weight: bold;"><?php echo $row['ten_sp']; ?></div>
                                        <div style="color: #666; font-size: 14px;">Giá: <?php echo number_format($row['gia_ban'], 0, ',', '.'); ?>đ</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; width: fit-content;">
                                    <a href="gio_hang.php?giam_id=<?php echo $id_sp; ?>" style="padding: 5px 12px; background: #f8f8f8; text-decoration: none; color: #333;">-</a>
                                    <span style="padding: 5px 15px; background: #fff;"><?php echo $so_luong; ?></span>
                                    <a href="gio_hang.php?tang_id=<?php echo $id_sp; ?>" style="padding: 5px 12px; background: #f8f8f8; text-decoration: none; color: #333;">+</a>
                                </div>
                            </td>
                            <td style="text-align: right; font-weight: bold;"><?php echo number_format($thanh_tien, 0, ',', '.'); ?>đ</td>
                            <td style="text-align: center;">
                                <a href="gio_hang.php?xoa_id=<?php echo $id_sp; ?>" style="color: #e74c3c; text-decoration: none;">Xóa</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <div style="margin-top: 30px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <a href="index.php" style="color: #666; text-decoration: none;">← Tiếp tục mua sắm</a>
                        </div>
                        <div style="text-align: right;">
                            <p style="font-size: 18px;">Tổng tạm tính: <b><?php echo number_format($tong_cong, 0, ',', '.'); ?>đ</b></p>
                            <a href="gio_hang.php?step=2" class="btn-action">TIẾP TỤC THANH TOÁN</a>
                        </div>
                    </div>
                </div>

            <!-- STEP 2: SHIPPING INFO -->
            <?php elseif ($step == 2): ?>
                <div class="content-box" style="max-width: 600px; margin: 0 auto;">
                    <h3>Thông tin giao hàng</h3>
                    <form action="gio_hang.php?step=3" method="post">
                        <div class="form-group">
                            <label>Họ và tên người nhận</label>
                            <input type="text" name="ten" value="<?php echo htmlspecialchars($_SESSION['checkout_info']['ten'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input type="text" name="sdt" value="<?php echo htmlspecialchars($_SESSION['checkout_info']['sdt'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Địa chỉ chi tiết</label>
                            <textarea name="dia_chi" rows="4" required><?php echo htmlspecialchars($_SESSION['checkout_info']['dia_chi'] ?? ''); ?></textarea>
                        </div>
                        <div style="margin-top: 30px; display: flex; justify-content: space-between;">
                            <a href="gio_hang.php?step=1" class="btn-action btn-secondary">QUAY LẠI</a>
                            <button type="submit" name="submit_shipping" class="btn-action">TIẾP TỤC THANH TOÁN</button>
                        </div>
                    </form>
                </div>

            <!-- STEP 3: SUMMARY & PAYMENT -->
            <?php elseif ($step == 3): ?>
                <div style="display: flex; gap: 30px; align-items: flex-start;">
                    <div class="content-box" style="flex: 2;">
                        <h3>Hình thức thanh toán</h3>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <!-- COD -->
                            <div style="padding: 20px; background: #f9f9f9; border-radius: 8px; border: 1px solid #eee;" class="payment-option" onclick="selectPayment('COD')">
                                <label style="display: flex; align-items: center; gap: 15px; cursor: pointer;">
                                    <input type="radio" name="pttt_select" value="COD" checked style="width: 20px; height: 20px;" onclick="selectPayment('COD')">
                                    <div>
                                        <div style="font-weight: bold;">Thanh toán khi nhận hàng (COD)</div>
                                        <div style="font-size: 14px; color: #666;">Thanh toán bằng tiền mặt khi shipper giao hàng.</div>
                                    </div>
                                </label>
                            </div>

                            <!-- Bank Transfer -->
                            <div style="padding: 20px; background: #f9f9f9; border-radius: 8px; border: 1px solid #eee;" class="payment-option" onclick="selectPayment('TRANSFER')">
                                <label style="display: flex; align-items: center; gap: 15px; cursor: pointer;">
                                    <input type="radio" name="pttt_select" value="TRANSFER" style="width: 20px; height: 20px;" onclick="selectPayment('TRANSFER')">
                                    <div>
                                        <div style="font-weight: bold;">Chuyển khoản ngân hàng</div>
                                        <div style="font-size: 14px; color: #666;">Chuyển khoản qua mã QR hoặc số tài khoản ngân hàng.</div>
                                    </div>
                                </label>
                                <div id="transfer-info" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 14px;">
                                    <p><b>Số tài khoản:</b> 1234567890</p>
                                    <p><b>Ngân hàng:</b> MB Bank</p>
                                    <p><b>Chủ tài khoản:</b> SHOP THOI TRANG</p>
                                    <p><b>Nội dung:</b> DH <?php echo time(); ?></p>
                                </div>
                            </div>

                            <!-- Credit Card -->
                            <div style="padding: 20px; background: #f9f9f9; border-radius: 8px; border: 1px solid #eee;" class="payment-option" onclick="selectPayment('CARD')">
                                <label style="display: flex; align-items: center; gap: 15px; cursor: pointer;">
                                    <input type="radio" name="pttt_select" value="CARD" style="width: 20px; height: 20px;" onclick="selectPayment('CARD')">
                                    <div>
                                        <div style="font-weight: bold;">Thẻ tín dụng / Ghi nợ</div>
                                        <div style="font-size: 14px; color: #666;">Hỗ trợ Visa, Mastercard, JCB.</div>
                                    </div>
                                </label>
                                <div id="card-form" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                                    <div class="form-group">
                                        <label style="font-size: 13px;">Số thẻ</label>
                                        <input type="text" placeholder="0000 0000 0000 0000" style="padding: 8px;">
                                    </div>
                                    <div style="display: flex; gap: 10px;">
                                        <div class="form-group" style="flex: 1;">
                                            <label style="font-size: 13px;">Ngày hết hạn (MM/YY)</label>
                                            <input type="text" placeholder="MM/YY" style="padding: 8px;">
                                        </div>
                                        <div class="form-group" style="flex: 1;">
                                            <label style="font-size: 13px;">Mã CVV</label>
                                            <input type="password" placeholder="***" style="padding: 8px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <script>
                            function selectPayment(method) {
                                // Reset displays
                                document.getElementById('card-form').style.display = (method === 'CARD') ? 'block' : 'none';
                                document.getElementById('transfer-info').style.display = (method === 'TRANSFER') ? 'block' : 'none';
                                
                                // Reset border styles
                                document.querySelectorAll('.payment-option').forEach(el => el.style.borderColor = '#eee');
                                
                                // Update hidden input for final checkout
                                document.getElementById('final-pttt').value = method;
                                
                                // Set active radio
                                document.querySelector(`input[name="pttt_select"][value="${method}"]`).checked = true;
                                
                                // Highlight selected
                                event.currentTarget.style.borderColor = '#000';
                            }
                        </script>

                        <h3 style="margin-top: 40px;">Thông tin nhận hàng</h3>
                        <div style="padding: 20px; background: #f9f9f9; border-radius: 8px;">
                            <p><b>Người nhận:</b> <?php echo htmlspecialchars($_SESSION['checkout_info']['ten'] ?? ''); ?></p>
                            <p><b>SĐT:</b> <?php echo htmlspecialchars($_SESSION['checkout_info']['sdt'] ?? ''); ?></p>
                            <p><b>Địa chỉ:</b> <?php echo htmlspecialchars($_SESSION['checkout_info']['dia_chi'] ?? ''); ?></p>
                            <a href="gio_hang.php?step=2" style="font-size: 14px; color: #3498db;">Chỉnh sửa thông tin</a>
                        </div>
                    </div>

                    <div class="content-box" style="flex: 1;">
                        <h3>Tóm tắt đơn hàng</h3>
                        <?php 
                        $tong_tien_hang = 0;
                        foreach ($_SESSION['gio_hang'] as $id_sp => $so_luong) {
                            $res = mysqli_query($conn, "SELECT * FROM san_pham WHERE ma_sp = $id_sp");
                            $row = mysqli_fetch_assoc($res);
                            $tong_tien_hang += $row['gia_ban'] * $so_luong;
                        }
                        $so_tien_giam = $tong_tien_hang * $discount;
                        $tong_thanh_toan = $tong_tien_hang - $so_tien_giam;
                        ?>
                        <div class="price-row">
                            <span>Tạm tính (<?php echo array_sum($_SESSION['gio_hang']); ?> sản phẩm)</span>
                            <span><?php echo number_format($tong_tien_hang, 0, ',', '.'); ?>đ</span>
                        </div>
                        <?php if ($discount > 0): ?>
                        <div class="price-row" style="color: #27ae60;">
                            <span>Giảm giá (<?php echo $coupon_code; ?>)</span>
                            <span>-<?php echo number_format($so_tien_giam, 0, ',', '.'); ?>đ</span>
                        </div>
                        <?php endif; ?>
                        <div class="price-row">
                            <span>Phí vận chuyển</span>
                            <span>Miễn phí</span>
                        </div>
                        <hr style="border: none; border-top: 1px solid #eee; margin: 15px 0;">
                        <div class="price-row" style="font-weight: bold; font-size: 18px;">
                            <span>TỔNG CỘNG</span>
                            <span class="final-price"><?php echo number_format($tong_thanh_toan, 0, ',', '.'); ?>đ</span>
                        </div>

                        <form action="gio_hang.php?step=3" method="post" class="coupon-box">
                            <input type="text" name="coupon_code" placeholder="Nhập mã giảm giá..." value="<?php echo $coupon_code; ?>">
                            <button type="submit" name="apply_coupon">Áp dụng</button>
                        </form>
                        <div style="font-size: 13px; color: #666; margin-top: 10px; padding: 10px; border: 1px dashed #ccc; border-radius: 4px;">
                            <span style="font-weight: bold;">Mã hiện có:</span> <span style="color: #e67e22;">GIAMGIA10</span> (-10%), <span style="color: #e67e22;">PROMO20</span> (-20%)
                        </div>
                        <?php if ($coupon_code): ?>
                            <p style="font-size: 12px; color: #27ae60; margin-top: 5px;">* Đã áp dụng mã giảm giá: <?php echo $coupon_code; ?></p>
                        <?php endif; ?>

                        <form action="hoan_tat_thanh_toan.php" method="post">
                            <!-- Hidden inputs for final submission -->
                            <input type="hidden" name="ten" value="<?php echo htmlspecialchars($_SESSION['checkout_info']['ten'] ?? ''); ?>">
                            <input type="hidden" name="sdt" value="<?php echo htmlspecialchars($_SESSION['checkout_info']['sdt'] ?? ''); ?>">
                            <input type="hidden" name="dia_chi" value="<?php echo htmlspecialchars($_SESSION['checkout_info']['dia_chi'] ?? ''); ?>">
                            <input type="hidden" id="final-pttt" name="pttt" value="COD">
                            <input type="hidden" name="tong_cong" value="<?php echo $tong_thanh_toan; ?>">
                            
                            <?php if(isset($_SESSION['user_id'])): ?>
                                <button type="submit" class="btn-action" style="width: 100%; margin-top: 20px;">XÁC NHẬN ĐẶT HÀNG</button>
                            <?php else: ?>
                                <a href="tai_khoan.php" class="btn-action" style="width: 100%; margin-top: 20px; text-align: center;" onclick="alert('Bạn cần đăng nhập để đặt hàng!');">ĐĂNG NHẬP ĐỂ ĐẶT HÀNG</a>
                            <?php endif; ?>
                        </form>
                        <a href="gio_hang.php?step=1" style="display: block; text-align: center; margin-top: 15px; color: #666; font-size: 14px;">Thay đổi giỏ hàng</a>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="content-box" style="text-align: center; padding: 100px;">
                <p style="font-size: 18px; color: #666;">Giỏ hàng của bạn đang trống.</p>
                <a href="index.php" class="btn-action">TIẾP TỤC MUA SẮM</a>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>