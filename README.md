# Bài thực hành số 6 · Kết nối quy trình và kiểm thử các dịch vụ

**Môn Kiến trúc hướng dịch vụ (SOA)** · PIMS bán hàng nhà thuốc

Ứng dụng kết nối bốn dịch vụ để chọn thuốc, lập đơn, cập nhật kho, xác nhận thanh toán và giao hàng giả lập, sau đó thống kê doanh thu, giá vốn và lãi gộp. Dùng dữ liệu giả cho bài thực hành.

## Chạy ứng dụng

Cần Git và Docker Compose v2 với Linux containers. Lần dựng đầu cần Internet để lấy ảnh Docker và các thư viện đã khóa phiên bản.

```powershell
git clone https://github.com/thankqi11/SOA-BTH6.git
cd SOA-BTH6
docker compose up -d --build --wait
docker compose ps
```

Nếu đã có mã nguồn, chỉ cần chạy hai lệnh Docker trong thư mục chứa `compose.yaml`. Mở **[PIMS trên máy cục bộ](http://127.0.0.1:8086)**, chọn **Điền nhanh** rồi **Đăng nhập** với tài khoản `student` và mật khẩu `123456`. Mục **Kiến trúc SOA** cho biết mã HTTP và thời gian phản hồi của từng dịch vụ.

Docker khởi động 8 container và tự chạy migration, tạo tài khoản và 6 thuốc mẫu. Dùng `docker compose down` để dừng và giữ dữ liệu. Khởi động lại bằng `docker compose up -d --wait`. Các cổng chỉ mở trên máy cục bộ. BTH6 dùng volume riêng nên có thể chạy cùng BTH4.

## Trình diễn một lượt bán hàng

1. Vào **Danh mục thuốc** hoặc **Tạo đơn hàng**. Nhập tên Nguyễn Minh Anh và email `minhanh@example.org`.
2. Chọn 2 viên Paracetamol 500 mg, bấm **Thêm thuốc** và chọn 3 viên Vitamin C 500 mg. Kiểm tra tổng tiền **10.500 đ**, sau đó bấm **Lưu đơn hàng**.
3. Ở bộ dữ liệu mới, số lượng có thể đặt giảm lần lượt từ 100 xuống 98 và từ 50 xuống 47. Có thể sửa số lượng, thêm, bỏ dòng hoặc hủy đơn chờ. Hủy đơn sẽ hoàn kho.
4. Chọn **Xác nhận bán hàng** → **Đã thanh toán và giao hàng**. Bước này mô phỏng kết quả từ bên thứ ba. Đơn chuyển sang `completed`, khóa chỉnh sửa và gửi báo cáo. Kho giữ nguyên mức 98 và 47.
5. Mở **Báo cáo bán hàng**. Lọc theo ngày hoàn tất tại Việt Nam, chuyển giữa hai thẻ, mở chi tiết và **Tải CSV**. Đối chiếu số liệu của đơn vừa tạo với bảng dưới.

| Sản phẩm | Đã bán | Giá bán / viên | Giá gốc / viên | Doanh thu | Giá vốn | Lãi gộp |
|---|---:|---:|---:|---:|---:|---:|
| Paracetamol 500 mg | 2 | 1.500 | 900 | 3.000 | 1.800 | 1.200 |
| Vitamin C 500 mg | 3 | 2.500 | 1.600 | 7.500 | 4.800 | 2.700 |
| **Tổng (đồng)** | **5** | | | **10.500** | **6.600** | **3.900** |

## Kiến trúc và liên hệ với các bài trước

Kế thừa [BTH4](https://github.com/thankqi11/SOA-BTH4) về xác thực, sản phẩm, đơn hàng, bố cục PIMS và cách tổ chức mã. [BTH5](https://github.com/thankqi11/SOA-BTH5) tập trung vào báo cáo kho. BTH6 áp dụng cách tách dịch vụ báo cáo và lọc theo kỳ của BTH5, bổ sung dữ liệu bán hàng cùng sáu API báo cáo theo đề. Mã chạy độc lập trong kho này.

| Thành phần | Cổng | Chức năng và dữ liệu |
|---|---:|---|
| [Gateway](gateway/) | 8086 | Laravel 12, Blade, JavaScript. Lưu JWT trong phiên phía máy chủ và điều phối các yêu cầu của giao diện. |
| [Xác thực – BTH2](services/auth-service/) | 8600 | Lumen, SQLite. Đăng nhập và xác thực Bearer token. |
| [Sản phẩm – BTH3](services/product-service/) | 8601 | Lumen, MariaDB `product_service_db`. Danh mục, giá, tồn khả dụng và phân bổ theo đơn. |
| [Đơn hàng – BTH4](services/order-service/) | 8602 | Lumen, MariaDB `order_service_db`. Đơn, các dòng hàng, giá tại thời điểm đặt và trạng thái. |
| [Báo cáo – BTH5](services/report-service/) | 8603 | Lumen, MariaDB `report_service_db`. Tổng hợp đơn bán và thống kê từng sản phẩm. |

```mermaid
sequenceDiagram
    actor U as Người dùng
    participant G as PIMS Gateway
    participant A as Auth
    participant P as Product
    participant O as Order
    participant R as Report
    U->>G: Đăng nhập
    G->>A: POST /login
    A-->>G: JWT
    G->>P: GET /products
    G->>O: POST /orders
    loop Mỗi dòng thuốc
        G->>O: POST /order_items
        O->>P: GET /products/{id}
        O->>P: PUT /products/{id}
    end
    U->>G: Xác nhận đã thanh toán và nhận hàng
    G->>O: PUT /orders/{id} completed
    G->>R: POST /reports/orders
    R->>O: GET /orders/{id}
    G->>R: POST /reports/products
    R->>O: GET /orders/{id}
    G->>R: GET /reports/orders và GET /reports/products
    G-->>U: Tổng hợp, chi tiết và tệp CSV
```

Mỗi dịch vụ truy vấn cơ sở dữ liệu riêng. `Controllers` nhận yêu cầu, `Requests` kiểm tra dữ liệu, `Services` xử lý nghiệp vụ, `Repositories` truy vấn dữ liệu và `Clients` gọi HTTP. Các dịch vụ nghiệp vụ xác minh JWT qua `GET /auth`. [pims-common](packages/pims-common/) dùng chung phần gọi HTTP và xử lý lỗi. Xem [CheckoutService](gateway/app/Services/CheckoutService.php), [StockTransaction](services/order-service/app/Services/StockTransaction.php), [StockService](services/product-service/app/Services/StockService.php) và [ReportService](services/report-service/app/Services/ReportService.php) để theo dõi luồng.

## Gọi API trực tiếp

Gửi JSON với `Content-Type: application/json` và `Accept: application/json`. Dùng `Authorization: Bearer <access_token>` cho các yêu cầu sau khi đăng nhập. Ví dụ dưới đây dùng mã sản phẩm mẫu và giả sử mã đơn vừa tạo là 1. Thay mã bằng giá trị thực tế do API trả về.

| Bước | Cổng | Phương thức và đường dẫn | Nội dung |
|---|---:|---|---|
| 1 | 8600 | `POST /login` | `{"userName":"student","password":"MTIzNDU2"}` theo giao thức Base64 của BTH2. Lấy `access_token`. |
| 2 | 8601 | `GET /products` | Đọc `id`, `quantity`, `price` và `cost`. |
| 3 | 8602 | `POST /orders` | `{"customer_name":"Nguyễn Minh Anh","customer_email":"minhanh@example.org"}` |
| 4 | 8602 | `POST /order_items` | `{"order_id":1,"product_id":1,"quantity":2,"unit_price":"1500.00"}` |
| 5 | 8602 | `POST /order_items` | `{"order_id":1,"product_id":2,"quantity":3,"unit_price":"2500.00"}` |
| 6 | 8601 | `PUT /products/{id}` | Order tự gọi ở bước 4 và 5. Kiểm tra lại bằng `GET /products/{id}`. Tránh tự trừ lần nữa. |
| 7 | 8602 | `PUT /orders/1` | `{"status":"completed"}`. Muốn thử hoàn kho, dùng `cancelled` trên một đơn chờ khác. |
| 8 | 8603 | `POST /reports/orders` | Gửi nội dung báo cáo bên dưới. |
| 9 | 8603 | `POST /reports/products` | Gửi cùng nội dung để ghi nhận doanh số theo mặt hàng. |
| 10 | 8603 | `GET /reports/orders`, `GET /reports/orders/1` | Danh sách và chi tiết theo mã đơn. |
| 11 | 8603 | `GET /reports/products`, `GET /reports/products/2` | Tổng hợp và các đơn có sản phẩm số 2. |

```json
{
  "order_id": 1,
  "items": [
    {"product_id": 1, "total_sold": 2, "revenue": "1500.00", "cost": "900.00"},
    {"product_id": 2, "total_sold": 3, "revenue": "2500.00", "cost": "1600.00"}
  ]
}
```

- Theo đề, trong **yêu cầu** lập báo cáo, `revenue` là giá bán và `cost` là giá gốc **một đơn vị**. Trong **kết quả**, hai trường này là tổng doanh thu và tổng giá vốn sau khi nhân số lượng. `profit` bằng doanh thu trừ giá vốn. Dòng chi tiết có thêm `unit_price` và `unit_cost`.
- Máy chủ đối chiếu các dòng với đơn đã hoàn tất. Chỉ gửi `order_id` cũng được nếu muốn dịch vụ tự lấy toàn bộ dòng. Bốn API đọc báo cáo hỗ trợ `?from=2026-01-01&to=2026-12-31`, tính cả hai đầu theo giờ Việt Nam.
- `POST /orders` cũng nhận mảng `items` như BTH4 để tạo đơn nhiều dòng trong một lần. Khi gọi trực tiếp cổng 8602, thực hiện tiếp hai POST tại cổng 8603 sau khi hoàn tất. Giao diện web đã tự động thực hiện cả hai.
- `PUT /products/{id}` với `{"quantity":12}` dùng để đặt lại tồn khả dụng khi kiểm kê. Khi đặt hàng, dịch vụ đơn dùng khóa nội bộ và gửi mức phân bổ trước và sau theo mã đơn. Product khóa dòng, kiểm tra tồn và cập nhật phần chênh lệch trong giao dịch cục bộ.
- Chỉ đơn `pending` được sửa. Giá gốc và giá bán được lưu khi thêm sản phẩm. Đơn đã hoàn tất được giữ để đối soát. Gửi lại báo cáo trả HTTP 200 thay vì 201, doanh số chỉ được ghi một lần.
- Khi thêm một dòng thất bại, gateway yêu cầu xóa đơn đang lập và trả hàng về kho. Nếu không xác nhận được kết quả do mất kết nối, kiểm tra đơn và kho trước khi đặt lại. Nếu báo cáo gián đoạn, mở đơn hoàn tất và bấm **Đồng bộ lại** sau khi dịch vụ phục hồi. Các dịch vụ dùng giao dịch cục bộ và thao tác bù qua HTTP.

## Kiểm thử

**Postman** · Import [SOA-BTH6.postman_collection.json](postman/SOA-BTH6.postman_collection.json) và bấm **Run collection** theo thứ tự. Bộ 18 yêu cầu tự lưu token, mã sản phẩm và mã đơn. Mỗi lượt tạo một sản phẩm thử cùng một đơn hoàn tất, với doanh thu 7.500 đ, vốn 4.800 đ và lãi gộp 2.700 đ. BTH2 chỉ giữ phiên đăng nhập mới nhất của tài khoản, nên sau khi chạy Postman có thể cần đăng nhập lại trên web.

**Kiểm thử tự động trên dữ liệu riêng** · Dùng Node.js 20 trở lên và Docker Compose v2. Mở terminal ở thư mục gốc, chạy một trong hai lệnh.

```powershell
node tests/run.mjs
node tests/run.mjs --postman
```

Lệnh thứ hai chạy thêm Postman qua Newman 6 bằng `npx`. [Trình chạy](tests/run.mjs) dựng các ảnh ứng dụng, tạo project Docker tạm ở cổng tự cấp, thử ngắt và khởi động lại riêng dịch vụ báo cáo của project tạm, rồi dọn container và volume thử. Các tệp kiểm thử riêng khi chạy trực tiếp sẽ ghi vào các cổng mặc định của ứng dụng.

| Bộ kiểm thử | Nội dung |
|---|---|
| [integration.mjs](tests/integration.mjs) | JWT, dữ liệu sai, tranh chấp tồn kho, hủy đơn, giới hạn tiền, giá lịch sử, báo cáo trùng và lọc ngày. |
| [gateway.mjs](tests/gateway.mjs) | Phiên, liên lạc với bốn dịch vụ, hoàn tác đơn nhiều dòng bị lỗi và cập nhật số lượng. |
| [web.mjs](tests/web.mjs) | HTTP qua Blade, CSRF, tạo và hoàn tất đơn, báo cáo theo hai chiều và xuất CSV. |

Cấu hình và tài khoản trong kho dùng cho thực hành trên máy cá nhân. Thanh toán và vận chuyển chỉ được mô phỏng.
