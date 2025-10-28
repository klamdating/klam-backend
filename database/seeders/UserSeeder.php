<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('permissions')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $data = [
            //  $this->newPermission('Dashboard', 'DASHBOARD', 'Dashboard'),


            $this->newPermission('List', 'USER_LIST', 'User Management'),
            //$this->newPermission('User Profile', 'USER_PROFILE', 'User Management'),
            //$this->newPermission('Change Password', 'USER_CHANGE_PASSWORD', 'User Management'),
            $this->newPermission('Change Status', 'USER_CHANGE_STATUS', 'User Management'),

            $this->newPermission('List', 'SUB_ADMIN_LIST', 'Sub Admin Management'),
            $this->newPermission('Add', 'SUB_ADMIN_ADD', 'Sub Admin Management'),
            $this->newPermission('Edit', 'SUB_ADMIN_EDIT', 'Sub Admin Management'),
            $this->newPermission('Change Status', 'SUB_ADMIN_CHANGE_STATUS', 'Sub Admin Management'),

            // $this->newPermission('Notification Management', 'NOTIFICATION_MANAGEMENT', 'Notification Management'),
            $this->newPermission('List', 'NOTIFICATION_LIST', 'Notification Management'),
            $this->newPermission('DELETE', 'NOTIFICATION_DELETE', 'Notification Management'),
            $this->newPermission('Send', 'NOTIFICATION_SEND', 'Notification Management'),



            //   $this->newPermission('Dropdown Management', 'DROPDOWN_MANAGEMENT', 'Dropdown Management'),
            $this->newPermission('List', 'COUNTRY_LIST', 'Country'),
            $this->newPermission('Add', 'COUNTRY_ADD', 'Country'),
            $this->newPermission('Edit', 'COUNTRY_EDIT', 'Country'),
            $this->newPermission('Change Status', 'COUNTRY_CHANGE_STATUS', 'Country'),

            $this->newPermission('List', 'NATIONALITY_LIST', 'NATIONALITY'),
            $this->newPermission('Add', 'NATIONALITY_ADD', 'NATIONALITY'),
            $this->newPermission('Edit', 'NATIONALITY_EDIT', 'NATIONALITY'),
            $this->newPermission('Change Status', 'NATIONALITY_CHANGE_STATUS', 'NATIONALITY'),


            $this->newPermission('List', 'BODY_TYPE_LIST', 'Body TYPE'),
            $this->newPermission('Add', 'BODY_TYPE_ADD', 'Body TYPE'),
            $this->newPermission('Edit', 'BODY_TYPE_EDIT', 'Body TYPE'),
            $this->newPermission('Change Status', 'BODY_TYPE_CHANGE_STATUS', 'Body TYPE'),


            $this->newPermission('List', 'DRINKING_LIST', 'Drinking'),
            $this->newPermission('Add', 'DRINKING_ADD', 'Drinking'),
            $this->newPermission('Edit', 'DRINKING_EDIT', 'Drinking'),
            $this->newPermission('Change Status', 'DRINKING_CHANGE_STATUS', 'Drinking'),


            $this->newPermission('List', 'LIFESTYLE_CHOICES_LIST', 'Lifestyle Choices'),
            $this->newPermission('Add', 'LIFESTYLE_CHOICES_ADD', 'Lifestyle Choices'),
            $this->newPermission('Edit', 'LIFESTYLE_CHOICES_EDIT', 'Lifestyle Choices'),
            $this->newPermission('Change Status', 'LIFESTYLE_CHOICES_CHANGE_STATUS', 'Lifestyle Choices'),


            $this->newPermission('List', 'LOOKING_FOR_LIST', 'Looking For'),
            $this->newPermission('Add', 'LOOKING_FOR_ADD', 'Looking For'),
            $this->newPermission('Edit', 'LOOKING_FOR_EDIT', 'Looking For'),
            $this->newPermission('Change Status', 'LOOKING_FOR_CHANGE_STATUS', 'Looking For'),


            $this->newPermission('List', 'RELIGION_LIST', 'Religion'),
            $this->newPermission('Add', 'RELIGION_ADD', 'Religion'),
            $this->newPermission('Edit', 'RELIGION_EDIT', 'Religion'),
            $this->newPermission('Change Status', 'RELIGION_CHANGE_STATUS', 'Religion'),


            $this->newPermission('List', 'WORKOUT_LIST', 'Workout'),
            $this->newPermission('Add', 'WORKOUT_ADD', 'Workout'),
            $this->newPermission('Edit', 'WORKOUT_EDIT', 'Workout'),
            $this->newPermission('Change Status', 'WORKOUT_CHANGE_STATUS', 'Workout'),


            $this->newPermission('List', 'INTEREST_LIST', 'Interest'),
            $this->newPermission('Add', 'INTEREST_ADD', 'Interest'),
            $this->newPermission('Edit', 'INTEREST_EDIT', 'Interest'),
            $this->newPermission('Change Status', 'INTEREST_CHANGE_STATUS', 'Interest'),


            $this->newPermission('List', 'STANDOUT_FEATURE_LIST', 'Standout Feature'),
            $this->newPermission('Add', 'STANDOUT_FEATURE_ADD', 'Standout Feature'),
            $this->newPermission('Edit', 'STANDOUT_FEATURE_EDIT', 'Standout Feature'),
            $this->newPermission('Change Status', 'STANDOUT_FEATURE_CHANGE_STATUS', 'Standout Feature'),


            $this->newPermission('List', 'PARTNER_LIST', 'Partner'),
            $this->newPermission('Add', 'PARTNER_ADD', 'Partner'),
            $this->newPermission('Edit', 'PARTNER_EDIT', 'Partner'),
            $this->newPermission('Change Status', 'PARTNER_CHANGE_STATUS', 'Partner'),


            $this->newPermission('List', '3SOME_FANTASIES_LIST', '3Some Fantasies'),
            $this->newPermission('Add', '3SOME_FANTASIES_ADD', '3Some Fantasies'),
            $this->newPermission('Edit', '3SOME_FANTASIES_EDIT', '3Some Fantasies'),
            $this->newPermission('Change Status', '3SOME_FANTASIES_CHANGE_STATUS', '3Some Fantasies'),


            $this->newPermission('LIST', 'COIN_MANAGEMENT_LIST', 'Coin Management'),
            $this->newPermission('PURCHASE_LIST', 'COIN_MANAGEMENT_PURCHASE_LIST', 'Coin Management'),
            $this->newPermission('ADD', 'COIN_MANAGEMENT_ADD', 'Coin Management'),
            $this->newPermission('EDIT', 'COIN_MANAGEMENT_EDIT', 'Coin Management'),
            $this->newPermission('DELETE', 'COIN_MANAGEMENT_DELETE', 'Coin Management'),
            $this->newPermission('VIEW', 'COIN_MANAGEMENT_VIEW', 'Coin Management'),
            $this->newPermission('CHANGE STATUS', 'COIN_MANAGEMENT_CHANGE_STATUS', 'Coin Management'),



            $this->newPermission('LIST', 'GIFT_MANAGEMENT_LIST', 'Gift Management'),
            $this->newPermission('PURCHASE_LIST', 'GIFT_MANAGEMENT_PURCHASE_LIST', 'Gift Management'),
            $this->newPermission('ADD', 'GIFT_MANAGEMENT_ADD', 'Gift Management'),
            $this->newPermission('EDIT', 'GIFT_MANAGEMENT_EDIT', 'Gift Management'),
            $this->newPermission('DELETE', 'GIFT_MANAGEMENT_DELETE', 'Gift Management'),
            $this->newPermission('VIEW', 'GIFT_MANAGEMENT_VIEW', 'Gift Management'),
            $this->newPermission('CHANGE STATUS', 'GIFT_MANAGEMENT_CHANGE_STATUS', 'Gift Management'),


            $this->newPermission('LIST', 'SUBSCRIPTION_MANAGEMENT_LIST', 'Subscription Management'),
            $this->newPermission('ADD', 'SUBSCRIPTION_MANAGEMENT_ADD', 'Subscription Management'),
            $this->newPermission('EDIT', 'SUBSCRIPTION_MANAGEMENT_EDIT', 'Subscription Management'),
            $this->newPermission('VIEW', 'SUBSCRIPTION_MANAGEMENT_VIEW', 'Subscription Management'),
            $this->newPermission('CHANGE STATUS', 'SUBSCRIPTION_MANAGEMENT_CHANGE_STATUS', 'Subscription Management'),



            $this->newPermission('LIST', 'PAYMENT_MANAGEMENT_LIST', 'Payment Management'),
            $this->newPermission('View', 'PAYMENT_MANAGEMENT_VIEW', 'Payment Management'),
            $this->newPermission('Download CSV', 'PAYMENT_MANAGEMENT_DOWNLOAD_CSV', 'Payment Management'),


            $this->newPermission('LIST', 'REPORT_MANAGEMENT_LIST', 'Report Management'),
            $this->newPermission('View', 'REPORT_MANAGEMENT_VIEW', 'Report Management'),
            $this->newPermission('Change Status', 'REPORT_MANAGEMENT_CHANGE_STATUS', 'Report Management'),



            //$this->newPermission('System Management', 'SYSTEM_MANAGEMENT', 'System Management'),
            $this->newPermission('LIST', 'EMAIL_TEMPLATE_MANGER_LIST', 'Email Template Manager'),
            $this->newPermission('EDIT', 'EMAIL_TEMPLATE_MANGER_EDIT', 'Email Template Manager'),
            $this->newPermission('LIST', 'CMS_MANGER_LIST', 'CMS Manager'),
            $this->newPermission('EDIT', 'CMS_MANGER_EDIT', 'CMS Manager'),

            $this->newPermission('LIST', 'SUPPORT_MANAGEMENT_LIST', 'Support Management'),
            $this->newPermission('REPLY', 'SUPPORT_MANAGEMENT_REPLY', 'Support Management'),


            $this->newPermission('LIST', 'SETTING_MANAGEMENT_LIST', 'Setting Management'),
            $this->newPermission('ADD', 'SETTING_MANAGEMENT_ADD', 'Setting Management'),

            $this->newPermission('LIST', 'FAQ_LIST', 'Faq Management'),
            $this->newPermission('ADD', 'FAQ_ADD', 'Faq Management'),
            $this->newPermission('EDIT', 'FAQ_EDIT', 'Faq Management'),
            $this->newPermission('CHANGE STATUS', 'FAQ_CHANGE_STATUS', 'Faq Management'),


        ];

        DB::table('permissions')->insert($data);
    }

    public function newPermission($name, $action = '', $category = '')
    {
        return array(
            'name' => $name,
            'action' => $action,
            'group_name' => $category
        );
    }
}
