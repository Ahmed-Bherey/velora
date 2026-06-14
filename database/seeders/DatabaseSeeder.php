<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Hall;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create(['name'=>'Super Admin','email'=>'admin@restaurant.com','password'=>Hash::make('password')]);
        $admin->assignRole(UserRole::SUPER_ADMIN->value);

        $owner = User::factory()->create(['name'=>'Restaurant Owner','email'=>'owner@restaurant.com','password'=>Hash::make('password')]);
        $owner->assignRole(UserRole::RESTAURANT_OWNER->value);

        $manager = User::factory()->create(['name'=>'Branch Manager','email'=>'manager@restaurant.com','password'=>Hash::make('password')]);
        $manager->assignRole(UserRole::RESTAURANT_MANAGER->value);

        $customer = User::factory()->create(['name'=>'Test Customer','email'=>'customer@restaurant.com','password'=>Hash::make('password')]);
        $customer->assignRole(UserRole::CUSTOMER->value);

        // Plans
        Plan::create(['name'=>'Basic','slug'=>'basic','tier'=>'basic','price_monthly'=>99,'price_yearly'=>990,'max_branches'=>1,'max_tables'=>20,'is_active'=>true,'sort_order'=>1,'features'=>['reservations','menu_management','qr_ordering']]);
        Plan::create(['name'=>'Professional','slug'=>'professional','tier'=>'professional','price_monthly'=>299,'price_yearly'=>2990,'max_branches'=>5,'max_tables'=>100,'is_active'=>true,'sort_order'=>2,'features'=>['reservations','menu_management','analytics','loyalty','waiting_list','promotions']]);
        Plan::create(['name'=>'Enterprise','slug'=>'enterprise','tier'=>'enterprise','price_monthly'=>799,'price_yearly'=>7990,'max_branches'=>999999,'max_tables'=>999999,'is_active'=>true,'sort_order'=>3,'features'=>['all_features','dedicated_support']]);

        // Restaurant
        $restaurant = Restaurant::create(['owner_id'=>$owner->id,'name'=>'The Grand Table','slug'=>'the-grand-table','description'=>'Fine dining experience.','phone'=>'+20 100 000 0000','email'=>'info@grandtable.com','status'=>'active','working_hours'=>['monday'=>['open'=>'12:00','close'=>'23:00'],'tuesday'=>['open'=>'12:00','close'=>'23:00'],'wednesday'=>['open'=>'12:00','close'=>'23:00'],'thursday'=>['open'=>'12:00','close'=>'23:00'],'friday'=>['open'=>'12:00','close'=>'00:00'],'saturday'=>['open'=>'12:00','close'=>'00:00'],'sunday'=>['open'=>'13:00','close'=>'22:00']]]);
        $branch = RestaurantBranch::create(['restaurant_id'=>$restaurant->id,'name'=>'Main Branch','address'=>'123 Tahrir Square, Cairo, Egypt','phone'=>'+20 100 000 0001','latitude'=>30.0444,'longitude'=>31.2357,'is_active'=>true]);
        $hall = Hall::create(['branch_id'=>$branch->id,'name'=>'Main Hall','is_active'=>true]);

        // Tables
        foreach ([['T1',2,'circle',50,50,80,80,false],['T2',2,'circle',200,50,80,80,false],['T3',4,'rectangle',350,50,120,80,false],['T4',4,'rectangle',500,50,120,80,false],['T5',6,'rectangle',50,200,160,90,false],['T6',6,'rectangle',250,200,160,90,false],['T7',8,'rectangle',450,200,200,100,false],['T8',4,'square',50,350,100,100,false],['T9',4,'square',200,350,100,100,false],['VIP',8,'rectangle',350,350,200,120,true]] as [$n,$c,$s,$x,$y,$w,$h,$vip]) {
            Table::create(['hall_id'=>$hall->id,'name'=>$n,'capacity'=>$c,'shape'=>$s,'x_position'=>$x,'y_position'=>$y,'width'=>$w,'height'=>$h,'is_vip'=>$vip,'status'=>'available']);
        }

        // Menu
        $cat1 = MenuCategory::create(['restaurant_id'=>$restaurant->id,'name'=>'Starters','name_ar'=>'مقبلات','sort_order'=>1,'is_active'=>true]);
        $cat2 = MenuCategory::create(['restaurant_id'=>$restaurant->id,'name'=>'Main Courses','name_ar'=>'الأطباق الرئيسية','sort_order'=>2,'is_active'=>true]);
        $cat3 = MenuCategory::create(['restaurant_id'=>$restaurant->id,'name'=>'Drinks','name_ar'=>'المشروبات','sort_order'=>3,'is_active'=>true]);

        $menuItems = [
            [$cat1->id,'Hummus','حمص',35,false,false,false,false,300],
            [$cat1->id,'Mixed Salad','سلطة مشكل',45,false,false,false,false,null],
            [$cat2->id,'Grilled Chicken','دجاج مشوي',95,true,false,false,false,450],
            [$cat2->id,'Beef Kofta','كفتة لحم',110,true,false,false,true,null],
            [$cat2->id,'Grilled Fish','سمك مشوي',130,false,false,false,false,null],
            [$cat3->id,'Fresh Lemonade','ليمونادة طازجة',30,false,false,false,false,null],
            [$cat3->id,'Mango Juice','عصير مانجو',35,false,false,false,false,null],
        ];

        foreach ($menuItems as [$catId,$name,$nameAr,$price,$featured,$vegan,$gf,$spicy,$cal]) {
            MenuItem::create(['restaurant_id'=>$restaurant->id,'category_id'=>$catId,'name'=>$name,'name_ar'=>$nameAr,'base_price'=>$price,'status'=>'available','preparation_time'=>15,'is_featured'=>$featured,'is_vegan'=>$vegan,'is_gluten_free'=>$gf,'is_spicy'=>$spicy,'calories'=>$cal]);
        }

        $this->command->info('✅ Database seeded. Credentials: admin/owner/manager/customer @restaurant.com / password');
        $this->command->info('📦 Plans seeded: Basic (99 EGP/mo), Professional (299 EGP/mo), Enterprise (799 EGP/mo)');
    }
}
