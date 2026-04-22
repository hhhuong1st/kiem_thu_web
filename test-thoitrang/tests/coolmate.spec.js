const { test, expect } = require('@playwright/test');

test('Kiểm tra thay đổi trạng thái nút khi thêm vào giỏ hàng', async ({ page }) => {
  
  // 1. Thực hành: Mở trang web
  await page.goto('http://hhh.io.vn/index.php');

  // 2. Chọn button ‘Thêm vào giỏ hàng’ đầu tiên
  // Dựa vào HTML của bạn, nút có class là 'btn-them'
  const firstCartButton = page.locator('.btn-them').first();

  // 3. Xem phải nút có dòng chữ ‘Thêm vào giỏ hàng’
  await expect(firstCartButton).toContainText('Thêm vào giỏ hàng');

  // 4. Thực hiện thao tác click
  await firstCartButton.click();

  // Lưu ý: Vì nút của bạn gọi hàm onclick="addToCartAjax(this, '1')", 
  // đây là một thao tác bất đồng bộ (không load lại trang). 
  // Playwright có cơ chế auto-wait rất tốt, nhưng đôi khi với AJAX, 
  // chúng ta cần đảm bảo request mạng đã hoàn thành hoặc UI đã cập nhật.
  
  // 5. Xem nút có dòng chữ đã thay đổi thành ‘Xoá khỏi giỏ hàng’
  // Hàm expect này sẽ tự động đợi (retry) cho đến khi text thực sự thay đổi
  await expect(firstCartButton).toContainText('Xoá khỏi giỏ hàng');

  // 6. Kiểm tra các thao tác thực hiện (Xác thực thêm)
  // Dựa vào hình số 2 của bạn, sau khi click, số lượng giỏ hàng trên top bar cập nhật thành '1'
  const cartCountIndicator = page.locator('span.cart-count');
  await expect(cartCountIndicator).toHaveText('1');
});