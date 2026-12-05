# B2B Viking ERP — Backend / Functional Implementation Plan (9 Client Requirements)

**Target Branch:** `bug`  
**Architecture Standard:** Thin Controller + `FormRequest` + Domain `Service` / Query Layer (cPanel-compatible, Zero Redis Dependency)  
**Scope:** শুধুমাত্র **৯টি Backend / Functional** টাস্ক (`#2`, `#3`, `#4`, `#5`, `#7`, `#9 Without VAT`, `#12`, `#13`, `#14`)।  
*(Pure UI redesign `#1, #6, #20, #21` এবং Already-Done/Demo `#8, #10, #11, #15, #16, #17, #18, #19, #22` এই প্ল্যানের বাইরে রাখা হয়েছে।)*

---

## ১. আর্কিটেকচার নীতিমালা (Senior Developer Rules for All 9 Tasks)

1. **Thin Controller:** কন্ট্রোলার শুধু রিকোয়েস্ট নেবে, সার্ভিস কল করবে এবং ভিউ/JSON/রিডাইরেক্ট রিটার্ন করবে—কোনো inline `validate()` বা raw `DB::` লজিক থাকবে না।
2. **FormRequest:** সব ভ্যালিডেশন ও অথরাইজেশন ডেডিকেটেড `FormRequest` ক্লাসে থাকবে।
3. **Service / Query Layer:** সব বিজনেস লজিক, `DB::transaction`, ক্যালকুলেশন ও SQL অপ্টিমাইজেশন সার্ভিস ক্লাসে থাকবে (যাতে ভবিষ্যতে Blade থেকে React + Inertia-তে শুধু `return Inertia::render(...)` করেই মাইগ্রেট করা যায়)।
4. **cPanel Optimization:** সব নতুন কুয়েরিতে N+1 এড়ানো (`with()`), প্রয়োজনীয় কলামে Index, এবং Synchronous PDF জেনারেশন সাপোর্ট নিশ্চিত করা হবে।

---

## ২. মডিউল অনুযায়ী বিস্তারিত প্ল্যান (Execution Roadmap)

### টাস্ক ১ — #2: Dashboard Gross Profit Growth (`/admin/dashboard?period=ytd`)
* **বর্তমান গ্যাপ:** `DashboardController::index()`-এ `$grossProfit` ও `$grossMarginPct` আছে, কিন্তু আগের পিরিয়ডের সাথে তুলনামূলক **Growth %** ক্যালকুলেশন নেই।
* **করণীয়:**
  1. নতুন `app/Services/DashboardMetricsService.php` তৈরি করে KPI ক্যালকুলেশন কন্ট্রোলার থেকে সরানো।
  2. নির্বাচিত পিরিয়ড (`today`, `this_week`, `this_month`, `this_quarter`, `ytd`) অনুযায়ী বর্তমান ও পূর্ববর্তী সময়ের Gross Profit বের করে **Growth %** ও **Label** (যেমন: `vs Last YTD`) ক্যালকুলেট করা।
  3. `DashboardController` থেকে ডেটা পাস করে `resources/views/backend/dashboard.blade.php`-র Gross Profit কার্ডে Growth % দেখানো।

---

### টাস্ক ২ — #3: Top Customers CVR Number Field & Search (`/admin/reports/top-customers`)
* **বর্তমান গ্যাপ:** `users` টেবিলে `cvr_number` কলাম নেই এবং `ReportController::topCustomers()`-এ `orWhere` গ্রুপিং ফিক্স ও CVR সার্চ দরকার।
* **করণীয়:**
  1. মাইগ্রেশন: `users` টেবিলে nullable ও indexed `cvr_number` কলাম যোগ করা।
  2. `User` মডেল, `StoreUserRequest`, `UpdateUserRequest`, `UserService` এবং `users/create` ও `edit` ফর্মে `Company CVR Number` যোগ করা।
  3. নতুন `app/Services/Reports/TopCustomersReportService.php` তৈরি করে `ReportController@topCustomers` সরিয়ে নেওয়া, `cvr_number` (ও লিংকড `company.vat_number`)-এ নিরাপদ grouped সার্চ যুক্ত করা।
  4. `top_customers.blade.php` ও `top_customers_table.blade.php`-এ সার্চ প্লেসহোল্ডার আপডেট ও CVR ব্যাজ দেখানো।

---

### টাস্ক ৩ — #4 ও #5: Order PI Invoice Unification + Header/Footer (`/admin/orders` & `/orders/{id}/pi-invoice`)
* **বর্তমান গ্যাপ (কোড অডিটে প্রাপ্ত মূল কারণ):**
  1. **#4:** `app/Mail/OrderPiInvoiceReadyMail.php` (লাইন ৮৪) ইমেইলে অ্যাটাচ করছে `backend.orders.print_pdf` ("OUTLET/SHOP ORDER"), অথচ ভিউ ও `GeneratePdfJob` ব্যবহার করে `backend.orders.pi_invoice`! এই কারণেই ক্লায়েন্টের পাঠানো PI ও পোর্টালের PI মিলছে না।
  2. **#5:** `resources/views/backend/orders/pi_invoice.blade.php`-তে Header-এর `.company-info` টেক্সট অংশ কমেন্ট করা আছে (লাইন ৩১৬–৩২০) এবং `Company` (`vat_number`/CVR, phone, email, address) তথ্য অসম্পূর্ণ।
* **করণীয়:**
  1. নতুন `app/Services/OrderPiInvoiceService.php` তৈরি করে HTML ভিউ, Admin PDF, Customer PDF এবং ইমেইল অ্যাটাচমেন্ট—সবগুলোর জন্য একক ডেটা ও PDF সোর্স (`backend.orders.pi_invoice`) নিশ্চিত করা।
  2. `OrderPiInvoiceReadyMail`, `GeneratePdfJob`, `Backend\FrontendOrderController` এবং `Frontend\OrderController`-কে এই সার্ভিসে যুক্ত করা (এবং cPanel-এ কিউ ওয়ার্কার না চললেও যেন ডাউনলোডের সময় সাথে সাথে Sync PDF জেনারেট হয় তা নিশ্চিত করা)।
  3. `backend/orders/pi_invoice.blade.php`-র Header ও Footer-এ `GeneralSetting` ও অ্যাক্টিভ `Company`-র পূর্ণাঙ্গ তথ্য (নাম, CVR/VAT নং, ফোন, ইমেইল, ঠিকানা) সুন্দরভাবে প্রদর্শন করা।

---

### টাস্ক ৪ — #7 ও #9: Product/Purchase Tax (`%` / `Flat`) + `Without VAT (0% / Exempt)`
* **বর্তমান গ্যাপ:**
  1. **#7:** `products/create` ও `purchase/create`-এ `Tax` শুধু ডিরেক্ট টাকার অঙ্ক নেয়; `admin/taxes` থেকে সিলেক্ট বা `%` ক্যালকুলেশন নেই।
  2. **#9:** `ProductController::normalizeVatInput()` ও `CheckoutTaxResolver` এখন `0` ভ্যালু দিলেই তা `null` করে ডিফল্ট ২৫% ভ্যাট বসিয়ে দেয়—কোনো প্রোডাক্ট আলাদা করে ভ্যাট-ফ্রি রাখা যায় না।
* **করণীয়:**
  1. মাইগ্রেশন: `products` ও `purchase_details` টেবিলে `tax_id` (nullable FK -> `taxes`), `tax_type` (`flat`, `percent`), এবং `tax_rate` যোগ করা (আর `tax`/`tax_cost`-এ ফাইনাল টাকার অঙ্ক সংরক্ষিত থাকবে যাতে পুরোনো একাউন্টিং ও ল্যান্ডেড কস্ট ঠিক থাকে)।
  2. নতুন `app/Services/ProductPricingTaxService.php` তৈরি করে `tax_type = percent` হলে `Raw Material Cost`-এর ওপর ভিত্তি করে টাকার অঙ্ক ক্যালকুলেট করা এবং `vat_type = exempt` হলে `'exempt'` সংরক্ষণ করা।
  3. `CheckoutTaxResolver.php` আপডেট করা: `vat_type === 'exempt'` পেলে অটো `amount: 0.0` রিটার্ন করবে (ডিফল্ট ২৫%-এ ফেরত যাবে না)।
  4. `ProductCreateRequest`, `ProductUpdateRequest`, `ProductController`, `PurchaseController` এবং ফর্মগুলোতে (`product/create`, `product/edit`, `purchase/create`) `Tax` (`Flat / %` + `admin/taxes` ড্রপডাউন) ও `Without VAT (0% / Exempt)` অপশন যোগ করা।

---

### টাস্ক ৫ — #12: RFQ Specification / Comment Box (`/admin/rfqs/create`)
* **বর্তমান গ্যাপ:** `rfqs` টেবিল, `Rfq` মডেল, `StoreRfqRequest`/`UpdateRfqRequest` এবং `rfq/create.blade.php`-এ কোনো `specification` বা comment বক্স নেই।
* **করণীয়:**
  1. মাইগ্রেশন: `rfqs` টেবিলে nullable `specification` (`text`) কলাম যোগ করা।
  2. `Rfq` মডেল, `StoreRfqRequest`, `UpdateRfqRequest`, এবং `RfqService` আপডেট করা।
  3. `rfq/create.blade.php`, `rfq/edit.blade.php`, `rfq/show.blade.php`, `rfq/pdf.blade.php` এবং `rfq-notification.blade.php`-এ Specification সেকশন যোগ করা।

---

### টাস্ক ৬ — #13: Reviews Sequential Category-Style View (`/admin/reviews`)
* **বর্তমান গ্যাপ:** `ReviewController` সরাসরি কুয়েরি ও inline `validate()` রাখে এবং `ReviewDataTable`-এ Category আলাদা কলাম ও প্রোডাক্ট ক্যাটাগরির মতো পরিষ্কার ক্রমান্বয় (one-by-one) লিস্ট নেই।
* **করণীয়:**
  1. নতুন `app/Services/ReviewManagementService.php` ও `ToggleReviewStatusRequest` তৈরি করে `ReviewController` পাতলা করা।
  2. `ReviewDataTable` ও `backend/reviews/index.blade.php`-তে আলাদা **Category** কলাম, পরিষ্কার one-by-one রো স্ট্রাকচার (`CategoryDataTable`-এর মতো পরিচ্ছন্ন বিন্যাস) ও ক্যাটাগরি/প্রোডাক্ট ফিল্টারিং সমন্বয় করা।

---

### টাস্ক ৭ — #14: Product PI Direct Import Accuracy (`/admin/products/import`)
* **বর্তমান গ্যাপ (কোড অডিটে প্রাপ্ত মূল কারণ):** `app/Imports/ProductsImport.php` (১,৬৩৪ লাইন) বর্তমানে `ZipArchive` দিয়ে হাতে raw XML (`sheet1.xml`) পার্স করে এবং `(string)$item->t` পড়ে—ফলে Excel-এর Rich-Text ফরম্যাটেড সেল ফাঁকা হয়ে যায়, `.xls` ফাইল সাপোর্ট ভেঙে যায়, এবং খালি রো থাকলে ইনডেক্স সরে যায় (যদিও প্রজেক্টে `maatwebsite/excel` / `PhpSpreadsheet` ইনস্টল আছে!)।
* **করণীয়:**
  1. নতুন `ProductImportRequest` ও `app/Services/ProductImportService.php` তৈরি করে `ProductController` পাতলা করা।
  2. `ProductsImport.php`-এর Excel রিডিং ইঞ্জিনকে **`PhpOffice\PhpSpreadsheet\IOFactory`**-তে আপগ্রেড করা (সাথে এম্বেডেড ইমেজ এক্সট্রাকশন অক্ষত রাখা)।
  3. ফ্লেক্সিবল PI কলাম অ্যালিয়াস ম্যাপিং (`SKU`/`Item No`, `Unit Cost`/`Purchase Price`, `vat_type=exempt`, `tax_type`/`tax_rate`) ও পরিষ্কার রো-বাই-রো এরর রিপোর্ট যোগ করা।

---

## ৩. ভেরিফিকেশন ও টেস্টিং প্ল্যান

1. **Automated Feature Tests:**
   - বিদ্যমান Sales, Procurement, User, Review টেস্ট সুইট চালানো।
   - প্রতিটি নতুন ফিচারের জন্য ডেডিকেটেড Feature/Unit টেস্ট লিখে `php artisan test` পাস করানো।
2. **Static Analysis & Code Format:**
   - `./vendor/bin/pint --test` এবং `./vendor/bin/phpstan analyse` রান করে কোড কোয়ালিটি যাচাই করা।
3. **Browser Verification (`b2bvikingerp.test`):**
   - প্রতিটি মডিউল ব্রাউজারে ওপেন করে ডেটা সেভ, PDF জেনারেট, ইমেইল ও ক্যালকুলেশন লাইভ যাচাই করা।

