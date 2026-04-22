<style>
    /* Nút Mua ngay */
    .btn-mua {
        display: block;
        margin-bottom: 8px;
        background: #4186e0;
        color: white;
        text-decoration: none;
        padding: 10px;
        font-weight: bold;
        border-radius: 4px;
        transition: 0.3s;
    }
    .btn-mua:hover { background: #2d5e9e; }

    /* Nút Thêm vào giỏ */
    .btn-them {
        display: block;
        background: #fff;
        color: #000;
        border: 1px solid #000;
        text-decoration: none;
        padding: 10px;
        font-weight: bold;
        border-radius: 4px;
        transition: 0.3s;
    }
    .btn-them:hover { background: #504f4f; border: 1px solid #504f4f; color: #fff; }

    /* Nút Xoá khỏi giỏ */
    .btn-xoa {
        display: block;
        background: #e74c3c;
        color: #fff;
        border: 1px solid #e74c3c;
        text-decoration: none;
        padding: 10px;
        font-weight: bold;
        border-radius: 4px;
        transition: 0.3s;
    }
    .btn-xoa:hover { background: #c0392b; border: 1px solid #c0392b; }

    /* Trạng thái hết hàng */
    .het-hang {
        display: block;
        background: #ccc;
        color: #666;
        padding: 10px;
        font-weight: bold;
        border-radius: 4px;
        cursor: not-allowed;
        text-decoration: none;
    }
    .out-of-stock-label {
        color: #e74c3c;
        font-weight: bold;
        font-size: 14px;
        margin-bottom: 10px;
        display: block;
    }
    .product-item {
        background: white; 
        padding: 15px; 
        text-align: center; 
        box-sizing: border-box; 
        box-shadow: 0 4px 8px rgba(0,0,0,0.05); 
        border-radius: 8px; 
        position: relative;
        transition: transform 0.3s ease;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .product-item:hover {
        transform: translateY(-10px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .product-info {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    .button-group {
        margin-top: auto;
    }
</style>

<div class='product-item'>
    
    <img src='images/<?php echo $row['hinh_anh']; ?>' 
         style="width: 100%; height: 280px; object-fit: cover; border-radius: 4px; <?php echo ($row['so_luong'] <= 0) ? 'filter: grayscale(100%); opacity: 0.6;' : ''; ?>">
    
    <div class="product-info">
        <p style="margin: 15px 0 5px; font-size: 16px; color: #333; min-height: 48px; display: flex; align-items: center; justify-content: center;">
            <b><?php echo $row['ten_sp']; ?></b>
        </p>
        
        <div class='price' style="color: #e74c3c; font-weight: bold; font-size: 18px; margin-bottom: 15px;">
            <?php echo number_format($row['gia_ban'], 0, ',', '.'); ?>đ
        </div>
    </div>
    
    <div class="button-group">
        <?php if ($row['so_luong'] > 0): ?>
            <?php 
                $isInCart = isset($_SESSION['gio_hang'][$row['ma_sp']]);
                $btnText = $isInCart ? "Xoá khỏi giỏ hàng" : "Thêm vào giỏ hàng";
                $btnClass = $isInCart ? "btn-xoa" : "btn-them";
                $actionKieu = $isInCart ? "xoa" : "them";
                $ajaxUrl = "gio_hang.php?them_id=" . $row['ma_sp'] . "&kieu=them";
                if ($isInCart) {
                    $ajaxUrl = "gio_hang.php?xoa_id=" . $row['ma_sp'];
                }
            ?>
            
            <?php if(isset($_SESSION['user_name'])): ?>
                <a href="gio_hang.php?them_id=<?php echo $row['ma_sp']; ?>&kieu=mua" class="btn-mua">Mua ngay</a>
            <?php else: ?>
                <a href="tai_khoan.php" class="btn-mua" onclick="alert('Bạn cần đăng nhập để mua sản phẩm này!');">Mua ngay</a>
            <?php endif; ?>

            <a href="javascript:void(0);" 
               onclick="addToCartAjax(this, '<?php echo $row['ma_sp']; ?>')" 
               class="<?php echo $btnClass; ?>"
               data-product-id="<?php echo $row['ma_sp']; ?>">
                <?php echo $btnText; ?>
            </a>
        <?php else: ?>
            <span class="out-of-stock-label">TẠM HẾT HÀNG</span>
            <div class="het-hang">Ngừng nhận đơn</div>
        <?php endif; ?>
    </div>
</div>