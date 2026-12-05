# B2B Viking ERP — Client New Assessment Report (22 Items Audit & Separation)

**প্রজেক্ট:** B2B Viking ERP (`b2bviking.com`)  
**রিপোর্টের উদ্দেশ্য:** ক্লায়েন্টের পাঠানো নতুন ২২টি অ্যাসেসমেন্ট পয়েন্ট সরাসরি কোডবেস (`Controllers`, `Models`, `Services`, `Views`, `Routes`) যাচাই করে **UI/Frontend**, **Backend/Functional**, এবং **Already Implemented / Manual Demo**—এই ৩টি ভাগে আলাদা করা।

---

## ১. এক নজরে সারসংক্ষেপ (Quick Overview)

| ক্যাটাগরি | মোট পয়েন্ট | আইটেম নম্বরসমূহ | মূল করণীয় |
| :--- | :---: | :--- | :--- |
| **১. UI / Frontend কাজের অংশ** | **৪টি** | **#1, #6, #20, #21** | ডিজাইন, CSS ফিক্স ও চার্ট/গ্রাফ যুক্ত করা |
| **২. Backend / Functional ডেভেলপমেন্ট** | **৯টি** | **#2, #3, #4, #5, #7, #9** *(Without VAT)*, **#12, #13, #14** | মাইগ্রেশন, লজিক, সার্চ, টেমপ্লেট ও ক্যালকুলেশন |
| **৩. Already Exists (আগে থেকেই কোডে আছে)** | **৪টি** | **#8, #15, #16, #18** | ক্লায়েন্টকে দেখানো ও ব্যবহার বোঝানো |
| **৪. Client Training / Demo (কোনো বাগ নয়)** | **৫টি** | **#10, #11, #17, #19, #22** | লাইভ ডেমো বা গাইড/টুলটিপ দেওয়া |

> **মোট হিসাব:** ৪ (UI) + ৯ (Backend) + ৪ (Already Exists) + ৫ (Training/Demo) = **২২টি পয়েন্ট (১০০% সম্পূর্ণ)**। `#8` Procurement (`Purchase` / `PO + LC + GRN`) ফ্লো-তে আগে থেকেই অটো কাজ করে, আর `#7`-এ শুধু `Tax`-এ `Percent (%) / Flat` সিলেকশন যুক্ত হবে। নিচে প্রতিটির বিস্তারিত প্রমাণ দেওয়া হলো।

---

## ২. #7, #8, #9, #15 এবং #16 — বিশেষ যাচাইকৃত ফলাফল (Codebase Verification)

### ক) #7, #8, #9 ও #15 (Product Cost, Tax ও Dynamic VAT)
* **#9 (Dynamic VAT — ✅ আগে থেকেই আছে + `Without VAT` এনহ্যান্সমেন্ট সিদ্ধান্ত):**  
  `resources/views/backend/product/create.blade.php` এবং `edit.blade.php`-তে আগে থেকেই `vat_type` (`Use Dynamic Default`, `Percent (%)`, `Flat`) এবং `vat_value` ইনপুট রয়েছে। গ্লোবাল ডিফল্ট ভ্যাট `admin/taxes` (`TaxController`) থেকে নিয়ন্ত্রিত হয় এবং `app/Services/CheckoutTaxResolver.php` দিয়ে অটোমেটিক কাজ করে।  
  - **চূড়ান্ত সিদ্ধান্ত:** ডিফল্ট ২৫% চালু থাকলেও যেন নির্দিষ্ট কোনো প্রোডাক্ট ভ্যাট-মুক্ত রাখা যায়, সেজন্য **`Without VAT (0% / Exempt)`** অপশন যোগ করা হবে।
* **#15 (`admin/taxes` এর ব্যবহার — ℹ️ ব্যাখ্যা দরকার + ডাইনামিক লিংক):**  
  `admin/taxes`-এ তৈরি করা ট্যাক্সগুলো বর্তমানে `SalesOrderController`, `SalesQuotationController`, `SalesInvoiceController` এবং `CheckoutTaxResolver`-এ কাজ করে। এটি `products/create` ও `purchase/create`-এর সাথে যুক্ত না থাকায় ক্লায়েন্ট দেখতে পাননি।  
  - **চূড়ান্ত সিদ্ধান্ত:** `admin/taxes`-এর অ্যাক্টিভ রুলগুলো প্রোডাক্ট ও পারচেজ ফর্মে ডাইনামিকভাবে লোড করা হবে।
* **#7 (Product Create & Purchase-এ Tax শতাংশ `%` বা Flat সিলেকশন — চূড়ান্ত ডিজাইন):**  
  বর্তমানে `products/create.blade.php` ও `purchase/create.blade.php` দুই জায়গাতেই `Tax` শুধু সরাসরি টাকার অঙ্ক (Amount) হিসেবে ইনপুট নেয়।  
  - **চূড়ান্ত সিদ্ধান্ত:** `Raw Material Cost` এবং `Transport Cost` সবসময় সরাসরি টাকার অঙ্কে থাকবে; শুধু **`Tax`**-এর পাশে অ্যাডমিনের জন্য **`Percent (%)`** নাকি **`Flat (Amount)`** তা সিলেক্ট করার অপশন ও `admin/taxes` থেকে রুল নেওয়ার সুবিধা থাকবে। `%` দিলে অটো টাকার অঙ্ক হিসাব হয়ে Total Cost-এ যোগ হবে।
* **#8 (`Raw + Transport + Tax = Auto Total Cost` — ✅ Already Done in Procurement):**  
  - **Procurement (`PurchaseController@store` ও `backend/purchase/create.blade.php`):** এখানে ইতিমধ্যেই `raw_material_cost + tax_cost + transport_cost` যোগ হয়ে অটোমেটিক **Landed Unit Cost** (`$itemUnitCost = $rawMaterial + $tax + $transport`) ক্যালকুলেট হয় এবং নতুন প্রোডাক্টের `purchase_price` ফাঁকা থাকলে তা আপডেট করে। এছাড়া পূর্ণাঙ্গ Import ফ্লোতে **`LandedCostService`** ও **`StockReceiveService` (GRN)** LC/Transport/Overhead খরচ যোগ করে প্রকৃত Landed Cost হিসাব করে।  
  - **সিদ্ধান্ত:** আসল কস্টিং `Procurement`-এর সময়ই হয়, `products/create`-এ নয়। তাই `#8` আলাদা কাজ নয়—এটি আগেই তৈরি আছে; `#7`-এ `Tax` (`% / Flat`) আপডেট করলে অটো ক্যালকুলেশন সেটার সাথে নির্ভুলভাবে কাজ করবে।

### খ) #16 (Customer-wise Discount & Pricelist — ✅ মূল ফিচার আগে থেকেই আছে!)
* **Admin Global Discount Rule (`admin/discounts` ও `CheckoutDiscountResolver.php`):**  
  `admin/taxes`-এর মতোই হুবহু একই প্যাটার্নে `admin/discounts` (`App\Models\Discount`) তৈরি করা। এখানে `name`, `type` (`percent`/`flat`), `value`, `is_default`, `status` আছে—কোনো Customer সিলেকশন নেই। প্রোডাক্টে নিজস্ব ডিসকাউন্ট না থাকলে `CheckoutDiscountResolver` অটোমেটিক `is_default` ডিসকাউন্ট নেয়।
* **User-wise Fixed Discount (✅ আছে — `Frontend/CartController` লাইন ১১৬১–১১৮৩):**  
  `app/Models/User.php` ও `resources/views/backend/authorization/users/create.blade.php` / `edit.blade.php`-তে প্রতিটি কাস্টমারের জন্য **`discount_type` (`Percentage %` / `Flat Amount`)** ও **`discount_value`** সেট করা যায়। ওই কাস্টমার কার্টে অর্ডার করলে সিস্টেম স্বয়ংক্রিয়ভাবে সেই ডিসকাউন্ট কেটে নেয়।
* **Segment-wise Pricelist (✅ আছে):**  
  `app/Http/Controllers/Backend/PricelistController.php` ও `PricelistResolverService.php`-এর মাধ্যমে `customer_segment` (`retail`, `wholesale`, `b2b_vip`, `distributor`) অনুযায়ী আলাদা প্রাইস ও ডিসকাউন্ট সেট করা যায়।
* **ক্লায়েন্ট কেন #16 প্রশ্ন করেছেন?**  
  ক্লায়েন্ট ধরে নিয়েছেন `admin/discounts/2/edit` থেকেই কাস্টমারকে ডিসকাউন্ট অ্যাসাইন করতে হবে। তাকে `Users -> Edit` (কাস্টমার ডিসকাউন্ট) এবং `Pricelists` দেখালেই সমাধান হতে পারে; আর যদি তিনি `admin/discounts` থেকেই কাস্টমার সিলেক্ট করতে চান, তবে এখানে সরাসরি কাস্টমার সিলেকশন/অ্যাসাইনমেন্ট যোগ করা যাবে।

---

## ৩. ক্যাটাগরি অনুযায়ী ২২টি পয়েন্টের পূর্ণ তালিকা

### ক্যাটাগরি ১: UI / Frontend কাজের অংশ (৪টি)

| # | URL / মডিউল | ক্লায়েন্টের রিকোয়ারমেন্ট | প্রকৃত অবস্থা ও করণীয় |
| :---: | :--- | :--- | :--- |
| **1** | `/login` & `/admin/login` | Customer ও Admin-এর জন্য নতুন ইন্টারফেস | Pure Frontend/UI ডিজাইন কাজ (`Frontend\AuthController` ও `AuthenticatedSessionController` ভিউ)। |
| **6** | `/admin/dashboard` | Footer লাইন পুরোপুরি দেখা যায় না | `layouts/master.blade.php` এবং `layouts/navbar.blade.php`-এর `.main-footer` CSS ফিক্স করতে হবে। |
| **20** | `/admin/reports/profit-loss` | আরও গোছানো ও Graphical mode | `reports/financial/profit_loss.blade.php`-তে সুন্দর কার্ড লেআউট ও Chart.js/ApexCharts গ্রাফ যোগ করা। |
| **21** | `/admin/accounts/vendor-payments` | আরও সহজ ও Graph-এ কত পেমেন্ট হয়েছে তা দেখানো | `vendor_payments_index.blade.php`-তে সামারি কার্ড ও পেমেন্ট গ্রাফ যুক্ত করা। |

---

### ক্যাটাগরি ২: Backend / Functional কাজের অংশ (৯টি)
*(সব নতুন কাজ আমাদের সিনিয়র প্যাটার্ন — Thin Controller + FormRequest + Service অনুযায়ী করা হবে)*

| # | URL / মডিউল | ক্লায়েন্টের রিকোয়ারমেন্ট | প্রকৃত কোড অবস্থা ও করণীয় |
| :---: | :--- | :--- | :--- |
| **2** | `/admin/dashboard?period=ytd` | Gross Profit Growth ডেটা দেখানো | `DashboardController.php`-এ বর্তমানে `$grossProfit` ও `$grossMarginPct` আছে, কিন্তু আগের পিরিয়ডের সাথে তুলনামূলক **Growth %** নেই। ব্যাকএন্ড ক্যালকুলেশন + ড্যাশবোর্ড কার্ডে দেখাতে হবে। |
| **3** | `/admin/reports/top-customers` | সার্চ বারে Company CVR Number দিয়ে সার্চ | `users` টেবিলে এখনো `cvr_number` কলাম নেই (`Company` মডেলে `vat_number` আছে)। কলাম/মাইগ্রেশন + Customer ফর্ম + `ReportController@topCustomers` সার্চে যোগ করতে হবে। |
| **4** | `/admin/orders` | পাঠানো PI Invoice যেন একই থাকে | `FrontendOrderController` থেকে ইমেইল/স্টোরেজ পিডিএফ (`invoices/pi-invoice-...`) ও ভিউ টেমপ্লেট হুবহু সিঙ্ক ও রিজেনারেট নিশ্চিত করতে হবে। |
| **5** | `/admin/orders/{id}/pi-invoice` | Header ও Footer-এ প্রয়োজনীয় সব তথ্য | `backend/orders/pi_invoice.blade.php`-র Header/Footer-এ `GeneralSetting` / `Company` (CVR/VAT, ব্যাংক, ঠিকানা, যোগাযোগ) পূর্ণাঙ্গভাবে ডাইনামিক করতে হবে। |
| **7** | `/admin/products/create` ও `purchase/create` | Tax শতাংশ (`%`) বা Flat ডাইনামিক | শুধু `Tax`-এ **Flat / Percent (%)** সিলেকশন + `admin/taxes` ড্রপডাউন লিংক এবং `%` থেকে অটো অ্যামাউন্ট ক্যালকুলেশন যুক্ত করা (`Raw` ও `Transport` টাকায় থাকবে)। |
| **9** | `/admin/products/create` ও `CheckoutTaxResolver` | `Without VAT (0% / Exempt)` অপশন | মূল Dynamic VAT (`Use Dynamic Default`, `Percent`, `Flat`) আগে থেকেই আছে; শুধু ডিফল্ট ২৫% চালু থাকলেও নির্দিষ্ট প্রোডাক্ট ভ্যাট-মুক্ত রাখতে **`Without VAT (0% / Exempt)`** অপশন যোগ করা। |
| **12** | `/admin/rfqs/create` | Specification লেখার জন্য Comment বক্স | `rfq/create.blade.php`-তে বর্তমানে কোনো textarea/specification বক্স নেই। মাইগ্রেশন, `Rfq` মডেল, `RfqController` এবং PDF/Email ভিউতে `specification / notes` ফিল্ড যুক্ত করতে হবে। |
| **13** | `/admin/reviews` | ক্যাটাগরির মতো রিভিউগুলো one-by-one সাজানো | `ReviewController@index` ও `ReviewDataTable` রিফ্যাক্টর করে প্রোডাক্ট/ক্যাটাগরি অনুযায়ী পরিষ্কার গ্রুপ/লিস্ট ভিউ তৈরি করা। |
| **14** | `/admin/products/import` | PI ডিরেক্ট ফাইল ইম্পোর্ট আরও একুরেট করা | `app/Imports/ProductsImport.php` (CSV/XLSX/XLS) অডিট করে কলাম ম্যাপিং, ট্যাক্স/ভ্যাট/কস্ট ও এরর হ্যান্ডলিং আরও নিখুঁত করা। |

---

### ক্যাটাগরি ৩: Already Done / Manual Explanation & Client Demo (৯টি)
*(এগুলোতে বড় কোনো কোড বাগ নেই; ক্লায়েন্টকে সিস্টেমের ব্যবহার দেখানো ও বোঝানোই মূল কাজ)*

| # | URL / মডিউল | ক্লায়েন্টের প্রশ্ন / নোট | আসল অবস্থা ও ক্লায়েন্টকে যা জানাতে হবে |
| :---: | :--- | :--- | :--- |
| **8** | Procurement (`Purchase` / `PO -> GRN`) | `Raw + Transport + Tax = Auto Total Cost` | **✅ আগে থেকেই Procurement-এ করা আছে:** পূর্ণাঙ্গ Procurement ফ্লো করলে অটোমেটিক Landed Unit Cost ক্যালকুলেট হয়—ক্লায়েন্টকে এটি বুঝিয়ে দিলেই হবে। |
| **15** | `/admin/taxes` | এই সেকশনের কাজ কী? প্রোডাক্টে কেন আসেনি? | এটি Quotation, Sales Order, Sales Invoice ও গ্লোবাল Checkout Default VAT-এ ব্যবহৃত হয়। `#7` যুক্ত করলে Product Create-এও কাজ করবে। |
| **16** | `/admin/discounts/2/edit` | নির্দিষ্ট কাস্টমারকে ডিসকাউন্ট কীভাবে দেব? | **✅ আগে থেকেই ২ জায়গায় আছে:** (১) Customer/User Edit-এ ফিক্সড ডিসকাউন্ট (`discount_type`, `discount_value`), (২) `admin/pricelists`-এ সেগমেন্ট ভিত্তিক প্রাইসলিস্ট। *(তবুও চাইলে `discounts`-এ কাস্টমার লিংক আলাদাভাবে যোগ করা যাবে।)* |
| **18** | `/admin/products/announcement` | প্রোডাক্ট নিয়ে টেক্সট লিখে পাঠানো যাবে কি না? | **✅ আগে থেকেই পুরোপুরি কাজ করে:** প্রোডাক্ট সিলেক্ট করে Subject ও Message বক্সে লিখেই ইমেইল পাঠানো যায়। |
| **10** | `/admin/delivery-orders/18` | Why I need this? | সেলস অর্ডারের পর ওয়্যারহাউস থেকে পণ্য ডিসপ্যাচ করে স্টক কমানো ও ডেলিভারি চালান (Challan) জেনারেটের জন্য এটি অপরিহার্য। |
| **11** | `/admin/sales-returns/create` | Returned — why this option? | কাস্টমার পণ্য ফেরত দিলে সেটি ইনভেন্টরিতে পুনরায় ঢোকানো (`Restock`), নষ্ট ঘোষণা (`Scrap`), বা ভেন্ডরকে ফেরত (`RTV`) দেওয়ার সঠিক স্টক ও Credit Note হিসাবের জন্য। |
| **17** | `/admin/document-sequences` | I don't know the functionality | সিস্টেমের সব ডকুমেন্ট (`SO-`, `DO-`, `PO-`, `GRN-`, `INV-`, `ST-PO-`) এর অটোমেটিক সিরিয়াল নম্বর ও প্রিফিক্স ফরম্যাট নিয়ন্ত্রণ করার সেটিংস। |
| **19** | `/admin/master/companies/create` | Which company will be here? | এখানে **নিজস্ব ব্যবসা প্রতিষ্ঠান / সাবসিডিয়ারি / ব্রাঞ্চ কোম্পানি** যুক্ত হয় (কাস্টমার বা সাপ্লায়ার নয়)। |
| **22** | Billing Workflow | How can I pay the bill (Demonstration) | `PO` &rarr; `GRN` &rarr; `Vendor Bill` &rarr; `admin/accounts/vendor-payments`-এ গিয়ে বিল পরিশোধ ও লেজার অ্যাডজাস্টমেন্টের পূর্ণাঙ্গ লাইভ ডেমো দেখাতে হবে। |

---

## ৪. কাজের সেরা ধারাবাহিকতা (Recommended Roadmap)

1. **ধাপ ১ — ক্লায়েন্ট কমিউনিকেশন ও কনফার্মেশন:**  
   ভাগ ৩-এর বিষয়গুলো (`#8`, `#10`, `#11`, `#15`, `#16`, `#17`, `#18`, `#19`, `#22`) ক্লায়েন্টকে পরিষ্কারভাবে বুঝিয়ে ও ডেমো দেখিয়ে কনফার্ম করা (এতে আপনার কাজের বোঝা প্রায় ৪০% কমে যাবে, এবং জানতে পারবেন `#16`-তে `User/Pricelist`-এর বাইরে আলাদা কিছু লাগবে কি না)।
2. **ধাপ ২ — Backend Functional কাজ (আমাদের নতুন সিনিয়র প্যাটার্নে — ৯টি):**  
   `#2 (Gross Profit Growth)`, `#3 (CVR Search)`, `#4 & #5 (PI Invoice)`, `#7 (Tax % / Flat)`, `#9 (Without VAT অপশন)`, `#12 (RFQ Spec)`, `#13 (Reviews)`, `#14 (Product Import)`।
3. **ধাপ ৩ — Frontend/UI Fix কাজ:**  
   `#6 (Footer CSS)`, `#1 (Login UI)`, `#20 (P&L Graphs)`, `#21 (Vendor Payment Graphs)`।
4. **ধাপ ৪ — Full Project Backend Refactor & Optimization (১১৪টি কন্ট্রোলার)** এবং **ধাপ ৫ — Inertia + React Conversion**।

