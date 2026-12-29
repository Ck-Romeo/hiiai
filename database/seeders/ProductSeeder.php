<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
 $products= [
    [
        'name' => 'Wireless Ergonomic Mouse',
        'description' => 'Comfortable wireless mouse with adjustable DPI and silent clicking.',
        'category' => 'Electronics',
        'price' => 29.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Mechanical Gaming Keyboard',
        'description' => 'RGB backlit mechanical keyboard with tactile blue switches.',
        'category' => 'Electronics',
        'price' => 79.50,
        'in_stock' => true,
    ],
    [
        'name' => '27-inch 4K Monitor',
        'description' => 'Ultra HD IPS monitor with HDR support and USB-C connectivity.',
        'category' => 'Electronics',
        'price' => 349.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Noise-Cancelling Wireless Headphones',
        'description' => 'Over-ear Bluetooth headphones with active noise cancellation and 30-hour battery life.',
        'category' => 'Electronics',
        'price' => 199.99,
        'in_stock' => true,
    ],
    [
        'name' => 'USB-C Multi-Port Hub',
        'description' => 'Adapter featuring 4K HDMI, 3x USB 3.0 ports, and 100W Power Delivery.',
        'category' => 'Electronics',
        'price' => 45.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Full HD Webcam with Privacy Shutter',
        'description' => '1080p webcam with dual microphones for crystal clear video conferencing.',
        'category' => 'Electronics',
        'price' => 59.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Portable Solid State Drive 1TB',
        'description' => 'High-speed external SSD with read speeds up to 1050MB/s.',
        'category' => 'Electronics',
        'price' => 109.99,
        'in_stock' => 110,
    ],
    [
        'name' => 'Laptop Stand Adjustable Aluminum',
        'description' => 'Ergonomic foldable laptop riser compatible with 10 to 17-inch devices.',
        'category' => 'Office Supplies',
        'price' => 34.50,
        'in_stock' => true,
    ],
    [
        'name' => 'Executive Office Chair',
        'description' => 'Ergonomic mesh office chair with lumbar support and adjustable armrests.',
        'category' => 'Furniture',
        'price' => 220.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Standing Desk Electric Dual Motor',
        'description' => 'Height-adjustable standing desk with memory presets and solid bamboo top.',
        'category' => 'Furniture',
        'price' => 499.00,
        'in_stock' => true,
    ],
    [
        'name' => 'LED Desk Lamp with Wireless Charger',
        'description' => 'Dimmable desk lamp featuring eye-caring light and base charging pad.',
        'category' => 'Office Supplies',
        'price' => 39.99,
        'in_stock' => true,
    ],
    [
        'name' => 'A4 Printer Paper 500 Sheets',
        'description' => 'Standard 80gsm multi-purpose white printing and copying paper.',
        'category' => 'Office Supplies',
        'price' => 8.50,
        'in_stock' => true,
    ],
    [
        'name' => 'Permanent Marker Pack (Black, 12-Count)',
        'description' => 'Quick-drying, water-resistant permanent markers for multiple surfaces.',
        'category' => 'Office Supplies',
        'price' => 12.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Heavy Duty Stapler',
        'description' => 'All-metal desk stapler with capacity for up to 50 sheets of paper.',
        'category' => 'Office Supplies',
        'price' => 15.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Shredder 12-Sheet Cross-Cut',
        'description' => 'Office paper, credit card, and staple shredder with continuous run time.',
        'category' => 'Office Supplies',
        'price' => 89.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Cloud Accounting Software Annual License',
        'description' => 'Full-featured accounting and invoicing software subscription for SMEs.',
        'category' => 'Software',
        'price' => 299.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Inventory Management Module Add-on',
        'description' => 'Advanced stock tracking, multi-warehouse, and reorder point automation.',
        'category' => 'Software',
        'price' => 149.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Payroll Processing Extension',
        'description' => 'Automated tax calculations, payslip generation, and direct deposit support.',
        'category' => 'Software',
        'price' => 199.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Cybersecurity Antivirus Suite (1 Year)',
        'description' => 'Real-time threat protection, firewall, and secure VPN for 5 devices.',
        'category' => 'Software',
        'price' => 49.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Project Management Tool Pro (Per User)',
        'description' => 'Task boards, Gantt charts, time tracking, and team collaboration features.',
        'category' => 'Software',
        'price' => 12.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Bluetooth Conference Speakerphone',
        'description' => 'Omnidirectional microphone and speaker for clear room meetings and calls.',
        'category' => 'Electronics',
        'price' => 129.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Smart Wi-Fi Power Strip',
        'description' => 'Surge protector with 4 smart outlets and 4 USB ports compatible with Alexa.',
        'category' => 'Electronics',
        'price' => 35.00,
        'in_stock' => true,
    ],
    [
        'name' => 'External Blu-ray DVD Writer',
        'description' => 'Ultra-slim portable optical drive USB 3.0 burner for PC and Mac.',
        'category' => 'Electronics',
        'price' => 78.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Wireless Presentation Clicker',
        'description' => 'Laser pointer and slide controller with USB receiver for lectures and meetings.',
        'category' => 'Office Supplies',
        'price' => 22.50,
        'in_stock' => true,
    ],
    [
        'name' => 'Whiteboard Magnetic 4x3 Feet',
        'description' => 'Wall-mounted dry erase board with aluminum frame and marker tray.',
        'category' => 'Furniture',
        'price' => 85.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Cork Bulletin Board 3x2 Feet',
        'description' => 'Natural cork notice board with sturdy wooden frame.',
        'category' => 'Furniture',
        'price' => 42.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Filing Cabinet 3-Drawer Metal',
        'description' => 'Lockable vertical file cabinet with smooth sliding drawers.',
        'category' => 'Furniture',
        'price' => 175.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Bookcase 5-Shelf Wooden',
        'description' => 'Sturdy open bookshelf for office archives and storage.',
        'category' => 'Furniture',
        'price' => 115.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Desk Mat Extra Large PU Leather',
        'description' => 'Waterproof mouse pad and keyboard protector surface desk blotter.',
        'category' => 'Office Supplies',
        'price' => 18.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Cable Management Sleeve Kit',
        'description' => 'Flexible cord organizer tubes and zip ties to declutter work desks.',
        'category' => 'Office Supplies',
        'price' => 14.50,
        'in_stock' => true,
    ],
    [
        'name' => 'Universal Travel Adapter',
        'description' => 'All-in-one international wall charger plug with dual USB ports.',
        'category' => 'Electronics',
        'price' => 21.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Rechargeable Handheld Vacuum',
        'description' => 'Cordless mini vacuum cleaner for desktop, keyboard, and car cleaning.',
        'category' => 'Electronics',
        'price' => 36.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Ergonomic Foot Rest Under Desk',
        'description' => 'Adjustable massage texture rocking footrest for posture support.',
        'category' => 'Furniture',
        'price' => 28.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Monitor Light Bar Screen Hanging Lamp',
        'description' => 'Auto-dimming LED task light for eye protection without screen glare.',
        'category' => 'Electronics',
        'price' => 42.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Ethernet Cable Cat6 Snagless (10ft)',
        'description' => 'High-speed gigabit LAN network patch cord.',
        'category' => 'Hardware',
        'price' => 9.99,
        'in_stock' => true,
    ],
    [
        'name' => 'HDMI 2.0 Cable 4K (6ft)',
        'description' => 'High-speed braided HDMI cord supporting 4X resolution at 60Hz.',
        'category' => 'Hardware',
        'price' => 11.50,
        'in_stock' => true,
    ],
    [
        'name' => 'Surge Protector 12-Outlet Tower',
        'description' => 'Vertical vertical power strip tower with USB ports and overload protection.',
        'category' => 'Hardware',
        'price' => 32.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Thermal Receipt Printer',
        'description' => 'High-speed POS printer for retail checkout and business invoices.',
        'category' => 'Hardware',
        'price' => 150.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Barcode Scanner Handheld Laser',
        'description' => 'Plug-and-play USB barcode reader for inventory and sales checkout.',
        'category' => 'Hardware',
        'price' => 45.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Cash Drawer Standard POS Metal',
        'description' => 'Heavy-duty cash register drawer with 5 bill and 8 coin slots.',
        'category' => 'Hardware',
        'price' => 89.00,
        'in_stock' => true,
    ],
    [
        'name' => 'Label Printer Professional Thermal',
        'description' => 'Desktop shipping and barcode label maker for warehouse and office.',
        'category' => 'Hardware',
        'price' => 129.99,
        'in_stock' => true,
    ],
    [
        'name' => 'Sticky Notes Super Sticky Pad (24 Pack)',
        'description' => 'Assorted bright color self-stick',
        'category' => 'Hardware',
        'price' => 129.99,
        'in_stock' => true,
    ],
];

foreach ($products as $product ) {
    Product::create($product);
}
    }


}
