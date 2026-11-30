<?php


Route::get('/', function () {
    dd('dk.staff');
});


$controller = "DKStaffController";


Route::match(['get','post'], 'login', $controller.'@login');
Route::match(['get','post'], 'logout', $controller.'@logout');
Route::match(['get','post'], 'logout_without_token', $controller.'@logout_without_token');


/*
 * 员工系统
 * 需要密码
 */
Route::group(['middleware' => ['dk.staff.user.login']], function () {

    $controller = 'DKStaffController';

    Route::match(['get','post'], '/my-account/my-password-change', $controller.'@o1__my_account__password_change');

    Route::post('/is_only_me', $controller.'@check_is_only_me');
});


/*
 * 员工系统
 * 需要登录
 */
Route::group(['middleware' => ['dk.staff.user.login','dk.staff.user.password_change']], function () {

    $controller = 'DKStaffController';


    Route::get('/', $controller.'@view__staff__index');
    Route::get('/301', $controller.'@view__staff__301');
    Route::get('/403', $controller.'@view__staff__403');
    Route::get('/404', $controller.'@view__staff__404');

    Route::get('/test', $controller.'@view__staff__test');




    // select2
    Route::post('/o1/select2/select2--company', $controller.'@o1__select2__company');
    Route::post('/o1/select2/select2--department', $controller.'@o1__select2__department');
    Route::post('/o1/select2/select2--team', $controller.'@o1__select2__team');
    Route::post('/o1/select2/select2--staff', $controller.'@o1__select2__staff');
    Route::post('/o1/select2/select2--client', $controller.'@o1__select2__client');
    Route::post('/o1/select2/select2--location', $controller.'@o1__select2__location');
    Route::post('/o1/select2/select2--project', $controller.'@o1__select2__project');
    Route::post('/o1/select2/select2--order', $controller.'@o1__select2__order');




    // 【公司】
    Route::post('/o1/company/company-list/datatable-query', $controller.'@o1__company__list__datatable_query');
    Route::post('/o1/company/item-get', $controller.'@o1__company__item_get');
    Route::post('/o1/company/item-save', $controller.'@o1__company__item_save');
    // 【公司】删除 & 恢复 & 永久删除
    Route::post('/o1/company/item-delete', $controller.'@o1__company__item_delete');
    Route::post('/o1/company/item-restore', $controller.'@o1__company__item_restore');
    Route::post('/o1/company/item-delete-permanently', $controller.'@o1__company__item_delete_permanently');
    // 【公司】启用 & 禁用
    Route::post('/o1/company/item-enable', $controller.'@o1__company__item_enable');
    Route::post('/o1/company/item-disable', $controller.'@o1__company__item_disable');
    // 【公司】操作记录
    Route::post('/o1/company/item-operation-record-list/datatable-query', $controller.'@o1__company__item_operation_record_list__datatable_query');




    // 【部门】
    Route::post('/o1/department/department-list/datatable-query', $controller.'@o1__department__list__datatable_query');
    Route::post('/o1/department/item-get', $controller.'@o1__department__item_get');
    Route::post('/o1/department/item-save', $controller.'@o1__department__item_save');
    // 【部门】删除 & 恢复 & 永久删除
    Route::post('/o1/department/item-delete', $controller.'@o1__department__item_delete');
    Route::post('/o1/department/item-restore', $controller.'@o1__department__item_restore');
    Route::post('/o1/department/item-delete-permanently', $controller.'@o1__department__item_delete_permanently');
    // 【部门】启用 & 禁用
    Route::post('/o1/department/item-enable', $controller.'@o1__department__item_enable');
    Route::post('/o1/department/item-disable', $controller.'@o1__department__item_disable');
    // 【部门】操作记录
    Route::post('/o1/department/item-operation-record-list/datatable-query', $controller.'@o1__department__item_operation_record_list__datatable_query');




    // 【团队】
    Route::post('/o1/team/team-list/datatable-query', $controller.'@o1__team__list__datatable_query');
    Route::post('/o1/team/item-get', $controller.'@o1__team__item_get');
    Route::post('/o1/team/item-save', $controller.'@o1__team__item_save');
    Route::post('/o1/team/item-save--by--super', $controller.'@o1__team__item_save__by__super');
    // 【团队】删除 & 恢复 & 永久删除
    Route::post('/o1/team/item-delete', $controller.'@o1__team__item_delete');
    Route::post('/o1/team/item-restore', $controller.'@o1__team__item_restore');
    Route::post('/o1/team/item-delete-permanently', $controller.'@o1__team__item_delete_permanently');
    // 【团队】启用 & 禁用
    Route::post('/o1/team/item-enable', $controller.'@o1__team__item_enable');
    Route::post('/o1/team/item-disable', $controller.'@o1__team__item_disable');
    // 【团队】操作记录
    Route::post('/o1/team/item-operation-record-list/datatable-query', $controller.'@o1__team__item_operation_record_list__datatable_query');




    // 【员工】
    Route::post('/o1/staff/staff-list/datatable-query', $controller.'@o1__staff__list__datatable_query');
    Route::post('/o1/staff/item-get', $controller.'@o1__staff__item_get');
    Route::post('/o1/staff/item-save', $controller.'@o1__staff__item_save');
    // 【员工】删除 & 恢复 & 永久删除
    Route::post('/o1/staff/item-delete', $controller.'@o1__staff__item_delete');
    Route::post('/o1/staff/item-restore', $controller.'@o1__staff__item_restore');
    Route::post('/o1/staff/item-delete-permanently', $controller.'@o1__staff__item_delete_permanently');
    // 【员工】启用 & 禁用
    Route::post('/o1/staff/item-enable', $controller.'@o1__staff__item_enable');
    Route::post('/o1/staff/item-disable', $controller.'@o1__staff__item_disable');
    // 【员工】登录
    Route::post('/o1/staff/item-password-reset', $controller.'@o1__staff__item_password_reset');
    Route::post('/o1/staff/item-login', $controller.'@o1__staff__item_login');
    // 【员工】操作记录
    Route::post('/o1/staff/item-operation-record-list/datatable-query', $controller.'@o1__staff__item_operation_record_list__datatable_query');




    // 【MAC】
    Route::post('/o1/mac-address/mac-address-list/datatable-query', $controller.'@o1__mac_address__list__datatable_query');
    Route::post('/o1/mac-address/item-get', $controller.'@o1__mac_address__item_get');
    Route::post('/o1/mac-address/item-save', $controller.'@o1__mac_address__item_save');
    // 【MAC】删除 & 恢复 & 永久删除
    Route::post('/o1/mac-address/item-delete', $controller.'@o1__mac_address__item_delete');
    Route::post('/o1/mac-address/item-restore', $controller.'@o1__mac_address__item_restore');
    Route::post('/o1/mac-address/item-delete-permanently', $controller.'@o1__mac_address__item_delete_permanently');
    // 【MAC】启用 & 禁用
    Route::post('/o1/mac-address/item-enable', $controller.'@o1__mac_address__item_enable');
    Route::post('/o1/mac-address/item-disable', $controller.'@o1__mac_address__item_disable');
    // 【MAC】登录
    Route::post('/o1/mac-address/item-password-reset', $controller.'@o1__mac_address__item_password_reset');
    Route::post('/o1/mac-address/item-login', $controller.'@o1__mac_address__item_login');
    // 【MAC】操作记录
    Route::post('/o1/mac-address/item-operation-record-list/datatable-query', $controller.'@o1__mac_address__item_operation_record_list__datatable_query');




    // 【地区】
    Route::post('/o1/location/location-list/datatable-query', $controller.'@o1__location__list__datatable_query');
    Route::post('/o1/location/item-get', $controller.'@o1__location__item_get');
    Route::post('/o1/location/item-save', $controller.'@o1__location__item_save');
    // 【地区】删除 & 恢复 & 永久删除
    Route::post('/o1/location/item-delete', $controller.'@o1__location__item_delete');
    Route::post('/o1/location/item-restore', $controller.'@o1__location__item_restore');
    Route::post('/o1/location/item-delete-permanently', $controller.'@o1__location__item_delete_permanently');
    // 【地区】启用 & 禁用
    Route::post('/o1/location/item-enable', $controller.'@o1__location__item_enable');
    Route::post('/o1/location/item-disable', $controller.'@o1__location__item_disable');
    // 【地区】操作记录
    Route::post('/o1/location/item-operation-record-list/datatable-query', $controller.'@o1__location__item_operation_record_list__datatable_query');




    // 【客户】
    Route::post('/o1/client/client-list/datatable-query', $controller.'@o1__client__list__datatable_query');
    Route::post('/o1/client/item-get', $controller.'@o1__client__item_get');
    Route::post('/o1/client/item-save', $controller.'@o1__client__item_save');
    // 【客户】删除 & 恢复 & 永久删除
    Route::post('/o1/client/item-delete', $controller.'@o1__client__item_delete');
    Route::post('/o1/client/item-restore', $controller.'@o1__client__item_restore');
    Route::post('/o1/client/item-delete-permanently', $controller.'@o1__client__item_delete_permanently');
    // 【客户】启用 & 禁用
    Route::post('/o1/client/item-enable', $controller.'@o1__client__item_enable');
    Route::post('/o1/client/item-disable', $controller.'@o1__client__item_disable');
    // 【客户】操作记录
    Route::post('/o1/client/item-operation-record-list/datatable-query', $controller.'@o1__client__item_operation_record_list__datatable_query');


    // 【项目】
    Route::post('/o1/project/project-list/datatable-query', $controller.'@o1__project__list__datatable_query');
    Route::post('/o1/project/item-get', $controller.'@o1__project__item_get');
    Route::post('/o1/project/item-team--get', $controller.'@o1__project__item_team__get');
    Route::post('/o1/project/item-staff--get', $controller.'@o1__project__item_staff__get');
    Route::post('/o1/project/item-save', $controller.'@o1__project__item_save');
    Route::post('/o1/project/item-team-set--save', $controller.'@o1__project__item_team_set__save');
    Route::post('/o1/project/item-staff-set--save', $controller.'@o1__project__item_staff_set__save');
    // 【项目】删除 & 恢复 & 永久删除
    Route::post('/o1/project/item-delete', $controller.'@o1__project__item_delete');
    Route::post('/o1/project/item-restore', $controller.'@o1__project__item_restore');
    Route::post('/o1/project/item-delete-permanently', $controller.'@o1__project__item_delete_permanently');
    // 【项目】启用 & 禁用
    Route::post('/o1/project/item-enable', $controller.'@o1__project__item_enable');
    Route::post('/o1/project/item-disable', $controller.'@o1__project__item_disable');
    // 【项目】操作记录
    Route::post('/o1/project/item-operation-record-list/datatable-query', $controller.'@o1__project__item_operation_record_list__datatable_query');








    // 【工单】列表
    Route::post('/o1/order/order-list/datatable-query', $controller.'@o1__order__list__datatable_query');
    Route::post('/o1/order/order-distribute-list/datatable-query', $controller.'@o1__order__distribute__list__datatable_query');
    Route::post('/o1/order/order-appealed-list/datatable-query', $controller.'@o1__order__appealed__list__datatable_query');
    // 【工单】创建&编辑
    Route::post('/o1/order/item-get', $controller.'@o1__order__item_get');
    Route::post('/o1/order/item-save', $controller.'@o1__order__item_save');
    Route::post('/o1/order/order-dental/item-save', $controller.'@o1__order_dental__item_save');
    Route::post('/o1/order/order-aesthetic/item-save', $controller.'@o1__order_aesthetic__item_save');
    Route::post('/o1/order/order-luxury/item-save', $controller.'@o1__order_dental__item_save');
    // 【工单】导入
    Route::post('/o1/order/order-dental/import--for--outer', $controller.'@o1__order_dental__import__for__outer');
    // 【工单】去重导入
    Route::post('/o1/order/import--by-txt', $controller.'@o1__order__import__by_txt');
    // 【工单】删除 & 恢复 & 永久删除
    Route::post('/o1/order/item-delete', $controller.'@o1__order__item_delete');
    Route::post('/o1/order/item-restore', $controller.'@o1__order__item_restore');
    Route::post('/o1/order/item-delete-permanently', $controller.'@o1__order__item_delete_permanently');
    // 【工单】启用 & 禁用
    Route::post('/o1/order/item-enable', $controller.'@o1__order__item_enable');
    Route::post('/o1/order/item-disable', $controller.'@o1__order__item_disable');
    // 【工单】发布
    Route::post('/o1/order/item-publish', $controller.'@o1__order__item_publish');
    // 【工单】发布
    Route::post('/o1/order/item--api-cpa-pushing', $controller.'@o1__order__item__api_cpa_pushing');
    // 【工单】完成
    Route::post('/o1/order/item-complete', $controller.'@o1__order__item_publish');
    // 【工单】跟进
    Route::post('/o1/order/item-follow-save', $controller.'@o1__order__item_follow_save');
    Route::post('/o1/order/item-detail-editing-save', $controller.'@o1__order__item_detail_editing_save');
    Route::post('/o1/order/item-inspecting-save', $controller.'@o1__order__item_inspecting_save');
    Route::post('/o1/order/item-inspecting--by-ai', $controller.'@o1__order__item_inspecting__by_ai__save');
    Route::post('/o1/order/bulk-inspecting--by-ai', $controller.'@o1__order__bulk_inspecting__by_ai__save');
    Route::post('/o1/order/item-converting--by-ai', $controller.'@o1__order__item_converting__by_ai__save');
    Route::post('/o1/order/bulk-converting--by-ai', $controller.'@o1__order__bulk_converting__by_ai__save');
    Route::post('/o1/order/item-appealing-save', $controller.'@o1__order__item_appealing_save');
    Route::post('/o1/order/item-appealed-confirming-save', $controller.'@o1__order__item_appealed_confirming_save');
    Route::post('/o1/order/item-appealed-handling-save', $controller.'@o1__order__item_appealed_handling_save');
    Route::post('/o1/order/item-delivering-save', $controller.'@o1__order__item_delivering_save');
    Route::post('/o1/order/bulk-delivering-save', $controller.'@o1__order__bulk_delivering_save');
    Route::post('/o1/order/item-delivering-save--by-fool', $controller.'@o1__order__item_delivering_save__by_fool');
    Route::post('/o1/order/bulk-delivering-save--by-fool', $controller.'@o1__order__bulk_delivering_save__by_fool');
    Route::post('/o1/order/item-distributing-save', $controller.'@o1__order__item_distributing_save');
    Route::post('/o1/order/bulk-distributing-save', $controller.'@o1__order__bulk_distributing_save');
    // 【工单】api
    Route::post('/o1/order/item-call-recording--get--by-api', $controller.'@o1__order__item_call_recording__get__by_api');
    Route::post('/o1/order/item-inspecting--by--ali-api', $controller.'@o1__order__item_inspecting__by__ali_api');
    Route::post('/o1/order/bulk-inspecting--by--ali-api', $controller.'@o1__order__bulk_inspecting__by__ali_api');
    // 【工单】操作记录
    Route::post('/o1/order/item-operation-record-list/datatable-query', $controller.'@o1__order__item_operation_record_list__datatable_query');
    Route::post('/o1/order/item-delivery-record-list/datatable-query', $controller.'@o1__order__item_delivery_record_list__datatable_query');
    Route::post('/o1/order/item-ai-converted-record-list/datatable-query', $controller.'@o1__order__item_ai_converted_record_list__datatable_query');
    Route::post('/o1/order/item-ai-record-list/datatable-query', $controller.'@o1__order__item_ai_record_list__datatable_query');




    // 【工单】列表
    Route::post('/o1/order-exception/order-exception-list/datatable-query', $controller.'@o1__order_exception__list__datatable_query');
    Route::get('/o1/order-exception/order-exception-export', $controller.'@o1__order_exception__export');




    // 【交付】列表
    Route::post('/o1/delivery/delivery-list/datatable-query', $controller.'@o1__delivery__list__datatable_query');
    Route::post('/o1/delivery/delivery-duplicate-list/datatable-query', $controller.'@o1__delivery__duplicate__list__datatable_query');
    // 【工单】删除 & 恢复 & 永久删除
    Route::post('/o1/delivery/item-delete', $controller.'@o1__delivery__item_delete');
    Route::post('/o1/delivery/bulk-exported-status-change', $controller.'@o1__delivery__bulk_exported_status_change');




    // 【AI】列表
    Route::post('/o1/ai/ai-converted-record-list/datatable-query', $controller.'@o1__ai__converted_record__list__datatable_query');
    Route::post('/o1/ai/ai-record-list/datatable-query', $controller.'@o1__ai__record__list__datatable_query');
    Route::post('/o1/ai/item-inspecting', $controller.'@o1__ai__item__inspecting');
    Route::post('/o1/ai/converted--item--get-result', $controller.'@o1__ai__converted__item__get_result');








    // 【API】【百应】
    Route::post('/o1/by/by-list/datatable-query', $controller.'@o1__by__list__datatable_query');
    Route::post('/o1/by/item-operation-record-list/datatable-query', $controller.'@v1_operate_for_by_item_operation_record_datatable_query');
    Route::post('/o1/by/item-get', $controller.'@o1__by__item_get');
    Route::post('/o1/by/item-save', $controller.'@o1__by__item_save');
    Route::post('/o1/by/item-preprocess', $controller.'@o1__by__item_preprocess');
    Route::post('/o1/by/item-publish', $controller.'@o1__by__item_publish');
    Route::post('/o1/by/item-inspecting', $controller.'@o1__by__item_inspecting');
    Route::post('/o1/by/item-deliver', $controller.'@o1__by__item_deliver');








    // 【导出】列表
    Route::post('/o1/export/export-list/datatable-query', $controller.'@o1__export__list__datatable_query');
    Route::get('/o1/export/order--export--by-ids', $controller.'@o1__export__order__export__by_ids');
    Route::get('/o1/export/delivery--export--by-ids', $controller.'@o1__export__delivery__export__by_ids');

    // 【导出-管理】
    Route::post('/o1/record/datatable-list-query', $controller.'@v1_operate_for_record_datatable_list_query');
    Route::post('/o1/export/export-list/datatable-query', $controller.'@o1__export__list__datatable_query');

    Route::get('/o1/export/order-export', $controller.'@o1__order_export');
    Route::get('/o1/export/order-export-by-ids', $controller.'@o1__order_export__by_ids');
    Route::get('/o1/export/delivery-export', $controller.'@o1__delivery_export');
    Route::get('/o1/export/duplicate-export', $controller.'@o1__duplicate_export');







    /*
     * download 下载
     */
    Route::get('/download/file-download', $controller.'@operate_download_file_download');
    Route::get('/download/call-recording-download', $controller.'@operate_download_call_recording_download');
    Route::get('/download/item-recording-download', $controller.'@operate_download_item_recording_download');
    Route::get('/download/phone-recording-download', $controller.'@operate_download_phone_recording_download');






    // 【记录】列表
    Route::post('/o1/record/record-list/datatable-query', $controller.'@o1__record__list__datatable_query');





    // 【统计】
    // 【生产统计】
    Route::post('/o1/statistic/production/project', $controller.'@o1__statistic__production__project');
    Route::post('/o1/statistic/production/department', $controller.'@o1__statistic__production__department');
    Route::post('/o1/statistic/production/team', $controller.'@o1__statistic__production__team');
    Route::post('/o1/statistic/production/team/v2', $controller.'@o1__statistic__production__team__v2');
    Route::post('/o1/statistic/production/team/v3', $controller.'@o1__statistic__production__team__v3');
    Route::post('/o1/statistic/production/order/rejected', $controller.'@o1__statistic__production__order__rejected');
    // 【生产统计】
    Route::post('/o1/statistic/production/caller-overview', $controller.'@o1__statistic__production__caller_overview');
    Route::post('/o1/statistic/production/caller-appealed', $controller.'@o1__statistic__production__caller_appealed');
    Route::post('/o1/statistic/production/caller-rank', $controller.'@o1__statistic__production__caller_rank');
    Route::post('/o1/statistic/production/caller-recent', $controller.'@o1__statistic__production__caller_recent');
    Route::post('/o1/statistic/production/caller-daily', $controller.'@o1__statistic__production__caller_daily');
    Route::post('/o1/statistic/production/inspector-overview', $controller.'@o1__statistic__production__inspector_overview');
    Route::post('/o1/statistic/production/operator-overview', $controller.'@o1__statistic__production__operator_overview');
    // 【交付统计】
    Route::post('/o1/statistic/marketing/project', $controller.'@o1__statistic__marketing__project');
    Route::post('/o1/statistic/marketing/project-team', $controller.'@o1__statistic__marketing__project_team');
    Route::post('/o1/statistic/marketing/client', $controller.'@o1__statistic__marketing__client');
    // 【销售统计】
    Route::post('/o1/statistic/marketing/company-overview', $controller.'@o1__statistic__marketing____company_overview');
    Route::post('/o1/statistic/marketing/company-daily', $controller.'@o1__statistic__marketing___company_daily');
    // 【销售统计】
    Route::post('/o1/statistic/marketing/company-daily', $controller.'@o1__statistic__marketing___company_daily');




    // 【项目日报】列表
    Route::post('/o1/statistic-list/statistic-project-daily/datatable-query', $controller.'@o1__statistic__project_daily__list__datatable_query');
    // 【项目日报】生成日报
    Route::post('/o1/statistic-list/statistic-project-daily/daily-create', $controller.'@o1__statistic__project_daily__create');
    // 【项目日报】字段修改
    Route::post('/o1/statistic-list/statistic-project-daily/item-field-set', $controller.'@o1__statistic__project_daily__item_field_set');
    // 【项目日报】确认 & 删除
    Route::post('/o1/statistic-list/statistic-project-daily/item-confirm', $controller.'@o1__statistic__project_daily__item_confirm');
    Route::post('/o1/statistic-list/statistic-project-daily/item-delete', $controller.'@o1__statistic__project_daily__item_delete');
    // 【项目日报】统计看板
    Route::post('/o1/statistic-list/statistic-project-show', $controller.'@o1__statistic__project__show');
    Route::post('/o1/statistic-list/statistic-project-detail', $controller.'@o1__statistic__project__detail');


    // 【客户日报】列表
    Route::post('/o1/statistic-list/statistic-client-daily/datatable-query', $controller.'@o1__statistic__client_daily__list__datatable_query');
    // 【客户日报】生成日报
    Route::post('/o1/statistic-list/statistic-client-daily/daily-create', $controller.'@o1__statistic__client_daily__create');
    // 【客户日报】字段修改
    Route::post('/o1/statistic-list/statistic-client-daily/item-field-set', $controller.'@o1__statistic__client_daily__item_field_set');
    // 【客户日报】确认 & 删除
    Route::post('/o1/statistic-list/statistic-client-daily/item-confirm', $controller.'@o1__statistic__client_daily__item_confirm');
    Route::post('/o1/statistic-list/statistic-client-daily/item-delete', $controller.'@o1__statistic__client_daily__item_delete');
    // 【客户日报】统计看板
    Route::post('/o1/statistic-list/statistic-client-show', $controller.'@o1__statistic__client__show');
    Route::post('/o1/statistic-list/statistic-client-detail', $controller.'@o1__statistic__client__detail');




    // 【通话分析】任务分析
    Route::post('/o1/statistic-call/statistic-task-analysis', $controller.'@o1_statistic__call_task_analysis__datatable_query');


});

