<?php
namespace App\Repositories\DK\DK_Staff;

use App\Models\DK\DK_Common\DK_Common__Company;
use App\Models\DK\DK_Common\DK_Common__Department;
use App\Models\DK\DK_Common\DK_Common__Team;
use App\Models\DK\DK_Common\DK_Common__Staff;

use App\Models\DK\DK_Common\DK_Common__Location;

use App\Models\DK\DK_Common\DK_Common__Client;
use App\Models\DK\DK_Common\DK_Common__Project;

use App\Models\DK\DK_Common\DK_Common__Order;
use App\Models\DK\DK_Common\DK_Common__Order__Import;
use App\Models\DK\DK_Common\DK_Common__Order__Exception;
use App\Models\DK\DK_Common\DK_Common__Order__Operation_Record;
use App\Models\DK\DK_Common\DK_Common__Delivery;

use App\Models\DK\DK_Common\DK_Pivot__Department_Project;
use App\Models\DK\DK_Common\DK_Pivot__Staff_Project;
use App\Models\DK\DK_Common\DK_Pivot__Team_Project;

use App\Models\DK\DK_Common\DK_Common__Order__AI_Converted__Record;
use App\Models\DK\DK_Common\DK_Common__Order__AI_Inspected__Record;


use App\Models\DK_CC\DK_CC_Call_Record;
use App\Models\DK_CC\DK_CC_Call_Statistic;

use App\Models\DK\DK_API_BY_Received;


use App\Jobs\DK\DK_AI_Inspect_Job;
use App\Jobs\DK\DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash;
use App\Jobs\DK\DK_AI_Convert_Job;
use App\Jobs\DK\DK_Push_Oder_to_Vos_Data_Job;
use App\Jobs\DK_Client\AutomaticDispatchingJob;


use App\Repositories\DK\DK_Staff\DK_Staff__CommonRepository;

use App\Repositories\Common\CommonRepository;

use Response, Auth, Validator, DB, Exception, Cache, Blade, Carbon, DateTime;
use QrCode, Excel;

class DK_Staff__OrderRepository {

    private $env;
    private $auth_check;
    private $me;
    private $me_admin;
    private $view_blade_403;
    private $view_blade_404;
    private $commonRepository;

    public function __construct()
    {
        $this->view_blade_403 = env('DK_STAFF__TEMPLATE').'403';
        $this->view_blade_404 = env('DK_STAFF__TEMPLATE').'404';

        Blade::setEchoFormat('%s');
        Blade::setEchoFormat('e(%s)');
        Blade::setEchoFormat('nl2br(e(%s))');

        $this->commonRepository = new DK_Staff__CommonRepository;
    }


    // 登录情况
    public function get_me()
    {
        if(Auth::guard("dk_staff_user")->check())
        {
            $admin = Auth::guard("dk_staff_user")->user();

            $this->auth_check = 1;
            $this->me = Auth::guard("dk_staff_user")->user();

            view()->share('me',$this->me);
        }
        else $this->auth_check = 0;

        view()->share('auth_check',$this->auth_check);

        if(isMobileEquipment()) $is_mobile_equipment = 1;
        else $is_mobile_equipment = 0;
        view()->share('is_mobile_equipment',$is_mobile_equipment);
    }




    // 【工单】返回-列表-数据
    public function o1__order__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

//        $query = DK_Common__Order::withTrashed()->select('dk_common__order.*');
        $query = DK_Common__Order::select('dk_common__order.*');


        if(in_array($me->staff_category,[41,51,61]))
        {
//            $query->where('dk_common__order.creator_department_id', $me->department_id);
//            $me_department_id = $me->department_id;
//            $project_ids = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me_department_id)->get()->pluck('project_id')->toArray();
//            $query->whereIn('dk_common__order.project_id', $project_ids);
//
////            if(count($project_ids) > 0) $query->whereIn('dk_common__order.project_id', $project_ids);
////            else $query->whereIn('dk_common__order.project_id', [-1]);
//
//            if($me->staff_position > 31)
//            {
//                $me_team_id = $me->team_id;
//                $project_ids = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me_team_id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_ids);
//
////                if(count($project_ids) > 0) $query->whereIn('dk_common__order.project_id', $project_ids);
////                else $query->whereIn('dk_common__order.project_id', [-1]);
//            }
        }



        if(!empty($post_data['id'])) $query->where('dk_common__order.id', $post_data['id']);
        if(!empty($post_data['remark'])) $query->where('dk_common__order.remark', 'like', "%{$post_data['remark']}%");
        if(!empty($post_data['description'])) $query->where('dk_common__order.description', 'like', "%{$post_data['description']}%");
        if(!empty($post_data['keyword'])) $query->where('dk_common__order.content', 'like', "%{$post_data['keyword']}%");
        if(!empty($post_data['name'])) $query->where('dk_common__order.name', 'like', "%{$post_data['name']}%");

        if(!empty($post_data['client_name'])) $query->where('dk_common__order.client_name', $post_data['client_name']);
        if(!empty($post_data['client_phone'])) $query->where('dk_common__order.client_phone', $post_data['client_phone']);
//        if(!empty($post_data['client_phone'])) $query->where('client_phone', 'like', "%{$post_data['client_phone']}");

        // 发布日期
        if(!empty($post_data['assign'])) $query->where('dk_common__order.published_date', $post_data['assign']);
//        if(!empty($post_data['assign_start'])) $query->where('published_date', '>=', $post_data['assign_start']);
//        if(!empty($post_data['assign_ended'])) $query->where('published_date', '<=', $post_data['assign_ended']);
        if(!empty($post_data['assign_start']) && !empty($post_data['assign_ended']))
        {
            $query->whereDate('dk_common__order.published_date', '>=', $post_data['assign_start']);
            $query->whereDate('dk_common__order.published_date', '<=', $post_data['assign_ended']);
        }
        else if(!empty($post_data['assign_start']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_start']);
        }
        else if(!empty($post_data['assign_ended']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_ended']);
        }


        // 交付日期
        if(!empty($post_data['delivered_date'])) $query->where('dk_common__order.delivered_date', $post_data['delivered_date']);



        // 工单种类 []
        if(isset($post_data['order_category']))
        {
            $order_category = intval($post_data['order_category']);
            if(!in_array($order_category,[-1]))
            {
                $query->where('dk_common__order.order_category', $order_category);
            }
        }
        // 拒单 []
        if(isset($post_data['order_rejected']))
        {
            $order_rejected_int = intval($post_data['order_rejected']);
            if($order_rejected_int == 1)
            {
                $query->whereIn('dk_common__order.inspected_result', ['拒绝','超区','超龄','不合格','虚假']);
            }
        }
        // 审核不一致 []
        if(isset($post_data['order_different']))
        {
            $order_different_int = intval($post_data['order_different']);
            if($order_different_int == 1)
            {

                $query->where(function ($query) {
                    $query->where(function ($query1) {

                        $query1->where('dk_common__order.inspecting_method', 21)
                            ->where('dk_common__order.manual_inspected_result', '!=', 'dk_common__order.ai_inspected_result');
                    })
                        ->orWhere(function ($query2) {

                            $query2->where('dk_common__order.inspecting_method', 0)
                                ->whereNotNull('dk_common__order.manual_inspected_result')
                                ->whereNotNull('dk_common__order.ai_inspected_result')
                                ->where('dk_common__order.manual_inspected_result', '!=', 'dk_common__order.ai_inspected_result');
                        });
                });
            }
        }



        // 工单类型 []
        if(isset($post_data['item_type']))
        {
            $order_type = intval($post_data['order_type']);
            if(!in_array($order_type,[-1]))
            {
                $query->where('dk_common__order.item_type', $order_type);
            }
        }


        // 创建方式 [人工|导入|api]
        if(isset($post_data['created_type']))
        {
            $created_type = intval($post_data['created_type']);
            if(!in_array($created_type,[-1]))
            {
                $query->where('dk_common__order.created_type', $created_type);
            }
        }
        // 来源 [人工|OKCC|LXY]
        if(isset($post_data['created_source']))
        {
            $created_source = intval($post_data['created_source']);
            if(!in_array($created_source,[-1]))
            {
                $query->where('dk_common__order.created_source', $created_source);
            }
        }

        // 地区
//        if(!empty($post_data['district_city'])) $query->where('location_city', $post_data['district_city']);
//        if(!empty($post_data['district_district'])) $query->where('location_district', $post_data['district_district']);
        if(!empty($post_data['location_city']))
        {
            if(!in_array($post_data['location_city'],[-1]))
            {
                $query->where('dk_common__order.location_city', $post_data['location_city']);
            }
        }
        if(!empty($post_data['location_district']))
        {
            if(!in_array($post_data['location_district'],[-1]))
            {
//                $query->where('dk_common__order.location_district', $post_data['location_district']);
                $query->whereIn('dk_common__order.location_district', $post_data['location_district']);
            }
        }


        // 部门
        if(!empty($post_data['department']))
        {
            $department_id_int = intval($post_data['department']);
            if(!in_array($department_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_department_id', $department_id_int);
            }
        }

        // 团队-单选
//        if(!empty($post_data['team']))
//        {
//            $team = intval($post_data['team']);
//            if(!in_array($team,[-1,0]))
//            {
//                $query->where('dk_common__order.creator_team_id', $team);
//            }
//        }
        // 团队-多选
        if(!empty($post_data['team_list']) && count($post_data['team_list']) > 0)
        {
            $query->whereIn('dk_common__order.creator_team_id', $post_data['team_list']);
        }
        // 小组-多选
        if(!empty($post_data['group_list']) && count($post_data['group_list']) > 0)
        {
            $query->whereIn('dk_common__order.creator_team_group_id', $post_data['group_list']);
        }


        // 员工
        if(!empty($post_data['staff']))
        {
            $staff_id_int = intval($post_data['staff']);
            if(!in_array($staff_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_id', $staff_id_int);
            }
        }

        // 质检员
        if(!empty($post_data['inspector']))
        {
            $inspector_id_int = intval($post_data['inspector']);
            if(!in_array($inspector_id_int,[-1,0]))
            {
                $query->where('dk_common__order.inspector_id', $inspector_id_int);
            }
        }



        // 项目
//        if(isset($post_data['project']))
//        {
//            $projectId = intval($post_data['project']);
//            if(!in_array($projectId,[-1,0]))
//            {
//                if(isset($post_data['distribute_type']) && $post_data['distribute_type'] == 1)
//                {
//                    $project = DK_Common__Project::find($post_data['project']);
//                    $project_ids = DK_Common__Project::select('id')
//                        ->where('item_status',1)
//                        ->where('location_city',$project->location_city)
//                        ->pluck('id');
//
//                    $query
//                        ->leftJoin('dk_common__delivery as d', function($join) use ($post_data,$project_ids) {
//                            $join->on('d.client_phone', '=', 'dk_common__order.client_phone')
//                                ->where('d.project_id', '=', $post_data['project']);
//                        })
//                        ->leftJoin('dk_common__order as o2', function($join) use ($projectId) {
//                            $join->on('o2.client_phone', '=', 'dk_common__order.client_phone')
//                                ->where('o2.project_id', '=', $projectId);
//                        })
//                        ->whereIn('dk_common__order.project_id', $project_ids)
//                        ->where('dk_common__order.project_id', '!=', $post_data['project'])
//                        ->whereNull('d.client_phone')
//                        ->whereNull('o2.id')
//                        ->where('dk_common__order.inspected_result','通过');
//                }
//                else
//                {
//                    $query->where('dk_common__order.project_id', $projectId);
//                }
//            }
//        }


        // 项目
        if(isset($post_data['project']))
        {
            $project = intval($post_data['project']);
            if(!in_array($project,[-1,0]))
            {
                $query->where('dk_common__order.project_id', $project);
            }
        }

        // 交付项目
        if(isset($post_data['delivered_project']))
        {
            $delivered_projectId = intval($post_data['delivered_project']);
            if(!in_array($delivered_projectId,[-1,0]))
            {
                if(isset($post_data['distribute_type']) && (int)$post_data['distribute_type'] == 1)
                {
                    $project = DK_Common__Project::find($delivered_projectId);
                    $project_ids = DK_Common__Project::select('id')
                        ->where('active',1)
                        ->where('item_status',1)
                        ->where('location_city',$project->location_city)
                        ->pluck('id');

                    $query
                        ->leftJoin('dk_common__delivery as d', function($join) use ($post_data,$delivered_projectId,$project_ids) {
                            $join->on('d.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('d.project_id', '=', $delivered_projectId);
                        })
                        ->leftJoin('dk_common__order as o2', function($join) use ($delivered_projectId) {
                            $join->on('o2.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('o2.delivered_project_id', '=', $delivered_projectId);
                        })
                        ->leftJoin('dk_common__order__import as i', function($join) use ($delivered_projectId) {
                            $join->on('i.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('i.delivered_project_id', '=', $delivered_projectId);
                        })
                        ->whereIn('dk_common__order.delivered_project_id', $project_ids)
                        ->where('dk_common__order.delivered_project_id', '!=', $delivered_projectId)
                        ->whereNull('d.client_phone')
                        ->whereNull('o2.id')
                        ->whereNull('i.client_phone')
                        ->whereIn('dk_common__order.inspected_result',['通过','折扣通过','郊区通过','内部通过','不合格']);
                }
                else
                {
                    $query->where('dk_common__order.delivered_project_id', $delivered_projectId);
                }
            }
        }


        // 交付客户
        if(isset($post_data['delivered_client']))
        {
            $client = intval($post_data['delivered_client']);
            if(!in_array($client,[-1,0]))
            {
                $query->where('dk_common__order.delivered_client_id', $client);
            }
        }


        // 客户类型
        if(isset($post_data['client_type']))
        {
            $client_type = intval($post_data['client_type']);
            if(!in_array($post_data['client_type'],[-1,0]))
            {
                $query->where('dk_common__order.client_type', $client_type);
            }
        }


        // 是否+V
        if(!empty($post_data['is_wx']))
        {
            $is_wx = intval($post_data['is_wx']);
            if(!in_array($is_wx,[-1]))
            {
                $query->where('dk_common__order.is_wx', $is_wx);
            }
        }


        // 审核状态
        if(!empty($post_data['ai_inspected_status']))
        {
            $ai_inspected_status_int = (int)$post_data['ai_inspected_status'];
            if(!in_array($ai_inspected_status_int,[-1]))
            {
                $query->where('dk_common__order.ai_inspected_status', $ai_inspected_status_int);
            }
        }


        // 审核状态
        if(!empty($post_data['inspected_status']))
        {
            $inspected_status = $post_data['inspected_status'];
            if(in_array($inspected_status,['待发布','待审核','已审核']))
            {
                if($inspected_status == '待发布')
                {
                    $query->where('dk_common__order.is_published', 0);
                }
                else if($inspected_status == '待审核')
                {
                    $query->where('dk_common__order.is_published', 1)->whereIn('inspected_status', [0,9]);
                }
                else if($inspected_status == '已审核')
                {
                    $query->where('dk_common__order.inspected_status', 1);
                }
            }
        }
        // 审核结果
        if(!empty($post_data['inspected_result']))
        {
//            $inspected_result = $post_data['inspected_result'];
//            if(in_array($inspected_result,config('info.inspected_result')))
//            {
//                $query->where('inspected_result', $inspected_result);
//            }
            if($me->creator_team_id > 0)
            {
                if(in_array('拒绝',$post_data['inspected_result']))
                {
                    $post_data['inspected_result'][] = '不合格';
                }
            }
            if(count($post_data['inspected_result']))
            {
                $query->whereIn('dk_common__order.inspected_result', $post_data['inspected_result']);
            }
        }
        // 审核结果[多选]
        if(!empty($post_data['inspected_result_2']))
        {
            if(count($post_data['inspected_result_2']))
            {
                $query->whereIn('dk_common__order.inspected_result_2', $post_data['inspected_result_2']);
            }
        }


        // 申诉状态
        if(!empty($post_data['appealed_status']))
        {
            $appealed_status = $post_data['appealed_status'];
            if(in_array($appealed_status,config('dk.common-config.appealed_status')))
            {
                if($appealed_status == '已申诉')
                {
                    $query->where('dk_common__order.appealed_status', '>', 0);
                }
                else if($appealed_status == '申诉申请')
                {
                    $query->where('dk_common__order.appealed_status', 1);
                }
                else if($appealed_status == '申诉中')
                {
                    $query->where('dk_common__order.appealed_status', 2);
                }
                else if($appealed_status == '申诉驳回')
                {
                    $query->where('dk_common__order.appealed_status', 7);
                }
                else if($appealed_status == '申诉结束')
                {
                    $query->whereIn('dk_common__order.appealed_status', [9,11,19]);
                }
                else if($appealed_status == '申诉成功')
                {
                    $query->where('dk_common__order.appealed_status', 11);
                }
                else if($appealed_status == '申诉失败')
                {
                    $query->where('dk_common__order.appealed_status', 19);
                }
            }
        }


        // 交付状态
        if(isset($post_data['delivered_status']))
        {
            $delivered_status = (int)$post_data['delivered_status'];
            if(!in_array($delivered_status,[-1]))
            {
                $query->where('dk_common__order.delivered_status', $delivered_status);
            }
//            if(in_array($delivered_status,['待交付','正常交付','已操作','已处理']))
//            {
//                if($delivered_status == '待交付')
//                {
//                    $query->where('dk_common__order.delivered_status', 0);
//                }
//                else if($delivered_status == '正常交付')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//                else if($delivered_status == '已操作')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//                else if($delivered_status == '已处理')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//            }
        }
        // 交付结果
        if(!empty($post_data['delivered_result']))
        {
            if(count($post_data['delivered_result']))
            {
                $query->whereIn('dk_common__order.delivered_result', $post_data['delivered_result']);
            }
        }


        // 牙齿数量[单选]
//        if(isset($post_data['field_1']))
//        {
//            $field_1_int = intval($post_data['field_1']);
//            if(!in_array($field_1_int,[-1]))
//            {
//                $query->where('dk_common__order.field_1', $field_1_int);
//            }
//        }
        // 牙齿数量[多选]
        if(!empty($post_data['field_1']))
        {
            if(count($post_data['field_1']))
            {
                $query->whereIn('dk_common__order.field_1', $post_data['field_1']);
            }
        }


        // 录音质量 []
        if(isset($post_data['recording_quality']))
        {
            $recording_quality = intval($post_data['recording_quality']);
            if(!in_array($recording_quality,[-1]))
            {
                $query->where('dk_common__order.recording_quality', $recording_quality);
            }
        }




        // 客服部
        if($me->staff_category == 41)
        {
            if($me->staff_position == 31)
            {
                // 部门总监
                $query->where('creator_department_id',$me->department_id);
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
                $query->where('creator_team_id',$me->team_id);
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
                $query->where('creator_team_id',$me->team_id);
                $query->where('creator_team_group_id',$me->team_group_id);
                $query->where('creator_team_group_id','>',0);
            }
            else if($me->staff_position == 99)
            {
                // 职员
                $query->where('creator_id', $me->id);
            }
        }

        // 质检部
        if($me->staff_category == 51)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->where('dk_common__order.is_published','=',1);

//            if($me->staff_position == 31)
//            {
//                // 部门总监
//                $project_list = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me->department_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 41)
//            {
//                // 团队经理（多对对）
//                $project_list = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me->team_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 61)
//            {
//                // 小组主管（多对对）
//                $staff_ids = DK_Common__Staff::select('id')->where('team_group_id',$me->id)->get()->pluck('id')->toArray();
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->whereIn('staff_id',$staff_ids)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 99)
//            {
//                // 职员（多对多）
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->where('staff_id',$me->id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
        }

        // 复核部
        if($me->staff_category == 61)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->whereIn('dk_common__order.appealed_status',[2,9,11,19]);

//            if($me->staff_position == 31)
//            {
//                // 部门总监（多对对）
//                $project_list = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me->department_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 41)
//            {
//                // 团队经理（多对对）
//                $project_list = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me->team_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 61)
//            {
//                // 小组主管（多对对）
//                $staff_ids = DK_Common__Staff::select('id')->where('team_group_id',$me->id)->get()->pluck('id')->toArray();
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->whereIn('staff_id',$staff_ids)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 99)
//            {
//                // 职员（多对多）
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->where('staff_id',$me->id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
        }

        // 运营部
        if($me->staff_category == 71)
        {
            $query->where('dk_common__order.is_published','=',1);

            if($me->staff_position == 31)
            {
                // 部门总监
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
            }
            else if($me->staff_position == 99)
            {
                // 职员
            }
        }


        $total = $query->count();
//        dd($total);

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 10;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy('dk_common__order.id', "desc");

        if($limit == -1) $list = $query->skip($skip)->take(200)->get();
        else $list = $query->skip($skip)->take($limit)->get();

        $list->load([
            'creator'=>function($query) { $query->select('id','name'); },
//            'owner'=>function($query) { $query->select('id','name'); },
            'inspector'=>function($query) { $query->select('id','name'); },
            'deliverer'=>function($query) { $query->select('id','name'); },
            'client_er'=>function($query) { $query->select('id','name'); },
            'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
            'delivered_project_er'=>function($query) { $query->select('id','name','alias_name'); },
            'delivered_client_er'=>function($query) { $query->select('id','name'); },
            'creator_team_er'=>function($query) { $query->select('id','name'); },
            'creator_team_group_er'=>function($query) { $query->select('id','name'); },
        ]);

//        $list = DK_Common__Order::whereIn('id', $query)
//            ->with([
//                'creator'=>function($query) { $query->select('id','name'); },
//                'owner'=>function($query) { $query->select('id','name'); },
//                'client_er'=>function($query) { $query->select('id','name'); },
//                'inspector'=>function($query) { $query->select('id','name'); },
//                'deliverer'=>function($query) { $query->select('id','name'); },
//                'project_er'=>function($query) { $query->select('id','name','alias_name'); },
//                'team_er',
//                'team_group_er',
//                'department_manager_er',
//                'department_supervisor_er'
//            ])
//            ->orderBy("id", "desc")
//            ->skip($skip)
//            ->take($limit)
//            ->get();




        // 电话号码查询，查询导入数据
        if($me->staff_category != 41)
        {
            if(!empty($post_data['client_phone']))
            {
                $query->where('dk_common__order.client_phone', $post_data['client_phone']);
                $query_import = DK_Common__Order__Import::withTrashed()->select('*')
                    ->with([
                        'delivered_project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                        'delivered_client_er'=>function($query) { $query->select(['id','name']); },
                    ])
                    ->where('client_phone',$post_data['client_phone'])
                    ->where('order_category',(int)$post_data['order_category']);


                // 交付项目
                if(isset($post_data['delivered_project']))
                {
                    $delivered_projectId = intval($post_data['delivered_project']);
                    if(!in_array($delivered_projectId,[-1,0]))
                    {
                        $query_import->where('delivered_project_id', $delivered_projectId);
                    }
                }


                // 交付客户
                if(isset($post_data['delivered_client']))
                {
                    $delivered_clientId = intval($post_data['delivered_client']);
                    if(!in_array($delivered_clientId,[-1,0]))
                    {
                        $query_import->where('delivered_client_id', $delivered_clientId);
                    }
                }

                $import_list = $query_import->get();
                foreach ($import_list as $k => $v)
                {
                    $import_list[$k]->created_type = 9;
                    $import_list[$k]->project_id = 0;
                    $import_list[$k]->is_repeat = 0;
                    $import_list[$k]->client_age = 0;
                    $import_list[$k]->client_name = null;
                    $import_list[$k]->client_type = null;
                    $import_list[$k]->client_intention = null;
                    $import_list[$k]->field_1 = null;
                    $import_list[$k]->location_city = null;
                    $import_list[$k]->description = null;
                    $import_list[$k]->work_shift = null;
                    $import_list[$k]->recording_address_list = null;
                    $import_list[$k]->recording_quality = 0;
                    $import_list[$k]->creator_team_id = 0;
                    $import_list[$k]->creator_team_group_id = 0;
                    $import_list[$k]->inspecting_method = 0;
                    $import_list[$k]->ai_inspected_status = 0;
                    $import_list[$k]->inspected_status = 1;
                    $import_list[$k]->inspected_result = '';
                    $import_list[$k]->delivered_status = 1;
                    $import_list[$k]->delivered_result = '';
                    $import_list[$k]->delivered_at = null;
                    $import_list[$k]->inspector_id = 0;
                    $import_list[$k]->inspected_at = null;
                    $import_list[$k]->published_at = null;
                    $import_list[$k]->api_is_pushed = 0;
                    $import_list[$k]->api_is_pushed_to_vos_data = 0;
                    $import_list[$k]->api_is_pushed_for_cpa = 0;
                }

                $list = $list->merge($import_list);

                $total = $list->count();

            }
        }



        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id,'FNJ2026');

            if($v->creator_id == $me->id)
            {
                $list[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $list[$k]->is_me = 0;
                $v->is_me = 0;
            }

            if(in_array($me->staff_category,[0,1,9]))
            {
            }
            else if(in_array($me->staff_category,[51]))
            {
//                $time = time();
//                if(($v->published_at > 0) && (($time - $v->published_at) > 86400))
                if( ($v->published_at > 0) && ($v->published_at < strtotime("yesterday")) )
                {
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }
            else if(in_array($me->staff_category,[41]))
            {
//                $time = time();
//                if(!$v->is_me || (($v->published_at > 0) && (($time - $v->published_at) > 86400)))
                if($me->staff_position != 31)
                {
                    // 电话两天后不可见
//                    if(!$v->is_me || (($v->published_at > 0) && ($v->published_at < strtotime("yesterday"))))
//                    {
//                        $client_phone = $v->client_phone;
//                        if(is_numeric($client_phone))
//                        {
//                            $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
//                        }
//                    }
                    // 电话不可见
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }

            $list[$k]->rejected_reason_text = '';
            if(!empty($v->rejected_reason))
            {
                // 分割字符串并过滤空值
                $ids = array_filter(explode('-', $v->rejected_reason));

                $reasons = config('dk.common-config.rejected_reason');

                // 使用集合映射并过滤无效ID
                $result = collect($ids)
                    ->map(function ($id) use ($reasons) {
                        return $reasons[$id] ?? null;
                    })
                    ->filter()  // 移除null值
                    ->implode('；');

                $list[$k]->rejected_reason_text = $result . '；';
            }

        }
//        dd($list->toArray());


//        if($me->id > 10000)
//        {
//            $record["creator_id"] = $me->id;
//            $record["record_category"] = 1; // record_category=1 browse/share
//            $record["record_type"] = 1; // record_type=1 browse
//            $record["page_type"] = 1; // page_type=1 default platform
//            $record["page_module"] = 2; // page_module=2 other
//            $record["page_num"] = ($skip / $limit) + 1;
//            $record["open"] = "order-list";
//            $record["from"] = request('from',NULL);
//            $this->record_for_user_visit($record);
//        }


        return datatable_response($list, $draw, $total);
    }
    // 【工单】返回-列表-数据
    public function o1__order__distribute__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

//        $query = DK_Common__Order::withTrashed()->select('dk_common__order.*');
        $query = DK_Common__Order::select('dk_common__order.*');


        if(in_array($me->staff_category,[41,51,61]))
        {
//            $query->where('dk_common__order.creator_department_id', $me->department_id);
//            $me_department_id = $me->department_id;
//            $project_ids = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me_department_id)->get()->pluck('project_id')->toArray();
//            $query->whereIn('dk_common__order.project_id', $project_ids);
//
////            if(count($project_ids) > 0) $query->whereIn('dk_common__order.project_id', $project_ids);
////            else $query->whereIn('dk_common__order.project_id', [-1]);
//
//            if($me->staff_position > 31)
//            {
//                $me_team_id = $me->team_id;
//                $project_ids = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me_team_id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_ids);
//
////                if(count($project_ids) > 0) $query->whereIn('dk_common__order.project_id', $project_ids);
////                else $query->whereIn('dk_common__order.project_id', [-1]);
//            }
        }



        if(!empty($post_data['id'])) $query->where('dk_common__order.id', $post_data['id']);
        if(!empty($post_data['remark'])) $query->where('dk_common__order.remark', 'like', "%{$post_data['remark']}%");
        if(!empty($post_data['description'])) $query->where('dk_common__order.description', 'like', "%{$post_data['description']}%");
        if(!empty($post_data['keyword'])) $query->where('dk_common__order.content', 'like', "%{$post_data['keyword']}%");
        if(!empty($post_data['name'])) $query->where('dk_common__order.name', 'like', "%{$post_data['name']}%");

        if(!empty($post_data['client_name'])) $query->where('dk_common__order.client_name', $post_data['client_name']);
        if(!empty($post_data['client_phone'])) $query->where('dk_common__order.client_phone', $post_data['client_phone']);
//        if(!empty($post_data['client_phone'])) $query->where('client_phone', 'like', "%{$post_data['client_phone']}");

        // 发布日期
        if(!empty($post_data['assign'])) $query->where('dk_common__order.published_date', $post_data['assign']);
//        if(!empty($post_data['assign_start'])) $query->where('published_date', '>=', $post_data['assign_start']);
//        if(!empty($post_data['assign_ended'])) $query->where('published_date', '<=', $post_data['assign_ended']);
        if(!empty($post_data['assign_start']) && !empty($post_data['assign_ended']))
        {
            $query->whereDate('dk_common__order.published_date', '>=', $post_data['assign_start']);
            $query->whereDate('dk_common__order.published_date', '<=', $post_data['assign_ended']);
        }
        else if(!empty($post_data['assign_start']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_start']);
        }
        else if(!empty($post_data['assign_ended']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_ended']);
        }


        // 交付日期
        if(!empty($post_data['delivered_date'])) $query->where('dk_common__order.delivered_date', $post_data['delivered_date']);



        // 工单种类 []
        if(isset($post_data['order_category']))
        {
            $order_category = intval($post_data['order_category']);
            if(!in_array($order_category,[-1]))
            {
                $query->where('dk_common__order.order_category', $order_category);
            }
        }
        // 拒单 []
        if(isset($post_data['order_rejected']))
        {
            $order_rejected_int = intval($post_data['order_rejected']);
            if($order_rejected_int == 1)
            {
                $query->whereIn('dk_common__order.inspected_result', ['拒绝','超区','超龄','不合格','虚假']);
            }
        }
        // 审核不一致 []
        if(isset($post_data['order_different']))
        {
            $order_different_int = intval($post_data['order_different']);
            if($order_different_int == 1)
            {

                $query->where(function ($query) {
                    $query->where(function ($query1) {

                        $query1->where('dk_common__order.inspecting_method', 21)
                            ->where('dk_common__order.manual_inspected_result', '!=', 'dk_common__order.ai_inspected_result');
                    })
                        ->orWhere(function ($query2) {

                            $query2->where('dk_common__order.inspecting_method', 0)
                                ->whereNotNull('dk_common__order.manual_inspected_result')
                                ->whereNotNull('dk_common__order.ai_inspected_result')
                                ->where('dk_common__order.manual_inspected_result', '!=', 'dk_common__order.ai_inspected_result');
                        });
                });
            }
        }



        // 工单类型 []
        if(isset($post_data['item_type']))
        {
            $order_type = intval($post_data['order_type']);
            if(!in_array($order_type,[-1]))
            {
                $query->where('dk_common__order.item_type', $order_type);
            }
        }


        // 创建方式 [人工|导入|api]
        if(isset($post_data['created_type']))
        {
            $created_type = intval($post_data['created_type']);
            if(!in_array($created_type,[-1]))
            {
                $query->where('dk_common__order.created_type', $created_type);
            }
        }

        // 地区
//        if(!empty($post_data['district_city'])) $query->where('location_city', $post_data['district_city']);
//        if(!empty($post_data['district_district'])) $query->where('location_district', $post_data['district_district']);
        if(!empty($post_data['location_city']))
        {
            if(!in_array($post_data['location_city'],[-1]))
            {
                $query->where('dk_common__order.location_city', $post_data['location_city']);
            }
        }
        if(!empty($post_data['location_district']))
        {
            if(!in_array($post_data['location_district'],[-1]))
            {
//                $query->where('dk_common__order.location_district', $post_data['location_district']);
                $query->whereIn('dk_common__order.location_district', $post_data['location_district']);
            }
        }


        // 部门
        if(!empty($post_data['department']))
        {
            $department_id_int = intval($post_data['department']);
            if(!in_array($department_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_department_id', $department_id_int);
            }
        }

        // 团队-单选
//        if(!empty($post_data['team']))
//        {
//            $team = intval($post_data['team']);
//            if(!in_array($team,[-1,0]))
//            {
//                $query->where('dk_common__order.creator_team_id', $team);
//            }
//        }
        // 团队-多选
        if(!empty($post_data['team_list']) && count($post_data['team_list']) > 0)
        {
            $query->whereIn('dk_common__order.creator_team_id', $post_data['team_list']);
        }
        // 小组-多选
        if(!empty($post_data['group_list']) && count($post_data['group_list']) > 0)
        {
            $query->whereIn('dk_common__order.creator_team_group_id', $post_data['group_list']);
        }


        // 员工
        if(!empty($post_data['staff']))
        {
            $staff_id_int = intval($post_data['staff']);
            if(!in_array($staff_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_id', $staff_id_int);
            }
        }

        // 质检员
        if(!empty($post_data['inspector']))
        {
            $inspector_id_int = intval($post_data['inspector']);
            if(!in_array($inspector_id_int,[-1,0]))
            {
                $query->where('dk_common__order.inspector_id', $inspector_id_int);
            }
        }



        // 项目
//        if(isset($post_data['project']))
//        {
//            $projectId = intval($post_data['project']);
//            if(!in_array($projectId,[-1,0]))
//            {
//                if(isset($post_data['distribute_type']) && $post_data['distribute_type'] == 1)
//                {
//                    $project = DK_Common__Project::find($post_data['project']);
//                    $project_ids = DK_Common__Project::select('id')
//                        ->where('item_status',1)
//                        ->where('location_city',$project->location_city)
//                        ->pluck('id');
//
//                    $query
//                        ->leftJoin('dk_common__delivery as d', function($join) use ($post_data,$project_ids) {
//                            $join->on('d.client_phone', '=', 'dk_common__order.client_phone')
//                                ->where('d.project_id', '=', $post_data['project']);
//                        })
//                        ->leftJoin('dk_common__order as o2', function($join) use ($projectId) {
//                            $join->on('o2.client_phone', '=', 'dk_common__order.client_phone')
//                                ->where('o2.project_id', '=', $projectId);
//                        })
//                        ->whereIn('dk_common__order.project_id', $project_ids)
//                        ->where('dk_common__order.project_id', '!=', $post_data['project'])
//                        ->whereNull('d.client_phone')
//                        ->whereNull('o2.id')
//                        ->where('dk_common__order.inspected_result','通过');
//                }
//                else
//                {
//                    $query->where('dk_common__order.project_id', $projectId);
//                }
//            }
//        }


        // 项目
        if(isset($post_data['project']))
        {
            $project = intval($post_data['project']);
            if(!in_array($project,[-1,0]))
            {
                $query->where('dk_common__order.project_id', $project);
            }
        }

        // 交付项目
        if(isset($post_data['delivered_project']))
        {
            $delivered_projectId = intval($post_data['delivered_project']);
            if(!in_array($delivered_projectId,[-1,0]))
            {
                if(isset($post_data['distribute_type']) && (int)$post_data['distribute_type'] == 1)
                {
                    $project = DK_Common__Project::find($delivered_projectId);
                    $project_ids = DK_Common__Project::select('id')
                        ->where('active',1)
                        ->where('item_status',1)
                        ->where('location_city',$project->location_city)
                        ->pluck('id');

                    $query
                        ->leftJoin('dk_common__delivery as d', function($join) use ($post_data,$delivered_projectId,$project_ids) {
                            $join->on('d.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('d.project_id', '=', $delivered_projectId);
                        })
                        ->leftJoin('dk_common__order as o2', function($join) use ($delivered_projectId) {
                            $join->on('o2.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('o2.delivered_project_id', '=', $delivered_projectId);
                        })
                        ->leftJoin('dk_common__order__import as i', function($join) use ($delivered_projectId) {
                            $join->on('i.client_phone', '=', 'dk_common__order.client_phone')
                                ->where('i.delivered_project_id', '=', $delivered_projectId);
                        })
                        ->whereIn('dk_common__order.delivered_project_id', $project_ids)
                        ->where('dk_common__order.delivered_project_id', '!=', $delivered_projectId)
                        ->whereNull('d.client_phone')
                        ->whereNull('o2.id')
                        ->whereNull('i.client_phone')
                        ->whereIn('dk_common__order.inspected_result',['通过','折扣通过','郊区通过','内部通过','不合格']);
                }
                else
                {
                    $query->where('dk_common__order.delivered_project_id', $delivered_projectId);
                }
            }
        }


        // 交付客户
        if(isset($post_data['delivered_client']))
        {
            $client = intval($post_data['delivered_client']);
            if(!in_array($client,[-1,0]))
            {
                $query->where('dk_common__order.delivered_client_id', $client);
            }
        }


        // 客户类型
        if(isset($post_data['client_type']))
        {
            $client_type = intval($post_data['client_type']);
            if(!in_array($post_data['client_type'],[-1,0]))
            {
                $query->where('dk_common__order.client_type', $client_type);
            }
        }


        // 是否+V
        if(!empty($post_data['is_wx']))
        {
            $is_wx = intval($post_data['is_wx']);
            if(!in_array($is_wx,[-1]))
            {
                $query->where('dk_common__order.is_wx', $is_wx);
            }
        }


        // 审核状态
        if(!empty($post_data['ai_inspected_status']))
        {
            $ai_inspected_status_int = (int)$post_data['ai_inspected_status'];
            if(!in_array($ai_inspected_status_int,[-1]))
            {
                $query->where('dk_common__order.ai_inspected_status', $ai_inspected_status_int);
            }
        }


        // 审核状态
        if(!empty($post_data['inspected_status']))
        {
            $inspected_status = $post_data['inspected_status'];
            if(in_array($inspected_status,['待发布','待审核','已审核']))
            {
                if($inspected_status == '待发布')
                {
                    $query->where('dk_common__order.is_published', 0);
                }
                else if($inspected_status == '待审核')
                {
                    $query->where('dk_common__order.is_published', 1)->whereIn('inspected_status', [0,9]);
                }
                else if($inspected_status == '已审核')
                {
                    $query->where('dk_common__order.inspected_status', 1);
                }
            }
        }
        // 审核结果
        if(!empty($post_data['inspected_result']))
        {
//            $inspected_result = $post_data['inspected_result'];
//            if(in_array($inspected_result,config('info.inspected_result')))
//            {
//                $query->where('inspected_result', $inspected_result);
//            }
            if($me->creator_team_id > 0)
            {
                if(in_array('拒绝',$post_data['inspected_result']))
                {
                    $post_data['inspected_result'][] = '不合格';
                }
            }
            if(count($post_data['inspected_result']))
            {
                $query->whereIn('dk_common__order.inspected_result', $post_data['inspected_result']);
            }
        }
        // 审核结果
        if(!empty($post_data['inspected_result_2']))
        {
            if(count($post_data['inspected_result_2']))
            {
                $query->whereIn('dk_common__order.inspected_result_2', $post_data['inspected_result_2']);
            }
        }


        // 申诉状态
        if(!empty($post_data['appealed_status']))
        {
            $appealed_status = $post_data['appealed_status'];
            if(in_array($appealed_status,config('dk.common-config.appealed_status')))
            {
                if($appealed_status == '已申诉')
                {
                    $query->where('dk_common__order.appealed_status', '>', 0);
                }
                else if($appealed_status == '申诉申请')
                {
                    $query->where('dk_common__order.appealed_status', 1);
                }
                else if($appealed_status == '申诉中')
                {
                    $query->where('dk_common__order.appealed_status', 2);
                }
                else if($appealed_status == '申诉驳回')
                {
                    $query->where('dk_common__order.appealed_status', 7);
                }
                else if($appealed_status == '申诉结束')
                {
                    $query->whereIn('dk_common__order.appealed_status', [9,11,19]);
                }
                else if($appealed_status == '申诉成功')
                {
                    $query->where('dk_common__order.appealed_status', 11);
                }
                else if($appealed_status == '申诉失败')
                {
                    $query->where('dk_common__order.appealed_status', 19);
                }
            }
        }


        // 交付状态
        if(isset($post_data['delivered_status']))
        {
            $delivered_status = (int)$post_data['delivered_status'];
            if(!in_array($delivered_status,[-1]))
            {
                $query->where('dk_common__order.delivered_status', $delivered_status);
            }
//            if(in_array($delivered_status,['待交付','正常交付','已操作','已处理']))
//            {
//                if($delivered_status == '待交付')
//                {
//                    $query->where('dk_common__order.delivered_status', 0);
//                }
//                else if($delivered_status == '正常交付')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//                else if($delivered_status == '已操作')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//                else if($delivered_status == '已处理')
//                {
//                    $query->where('dk_common__order.delivered_status', 1);
//                }
//            }
        }
        // 交付结果
        if(!empty($post_data['delivered_result']))
        {
            if(count($post_data['delivered_result']))
            {
                $query->whereIn('dk_common__order.delivered_result', $post_data['delivered_result']);
            }
        }


        // 录音质量 []
        if(isset($post_data['recording_quality']))
        {
            $recording_quality = intval($post_data['recording_quality']);
            if(!in_array($recording_quality,[-1]))
            {
                $query->where('dk_common__order.recording_quality', $recording_quality);
            }
        }




        // 客服部
        if($me->staff_category == 41)
        {
            if($me->staff_position == 31)
            {
                // 部门总监
                $query->where('creator_department_id',$me->department_id);
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
                $query->where('creator_team_id',$me->team_id);
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
                $query->where('creator_team_id',$me->team_id);
                $query->where('creator_team_group_id',$me->team_group_id);
                $query->where('creator_team_group_id','>',0);
            }
            else if($me->staff_position == 99)
            {
                // 职员
                $query->where('creator_id', $me->id);
            }
        }

        // 质检部
        if($me->staff_category == 51)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->where('dk_common__order.is_published','=',1);

//            if($me->staff_position == 31)
//            {
//                // 部门总监
//                $project_list = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me->department_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 41)
//            {
//                // 团队经理（多对对）
//                $project_list = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me->team_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 61)
//            {
//                // 小组主管（多对对）
//                $staff_ids = DK_Common__Staff::select('id')->where('team_group_id',$me->id)->get()->pluck('id')->toArray();
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->whereIn('staff_id',$staff_ids)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 99)
//            {
//                // 职员（多对多）
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->where('staff_id',$me->id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
        }

        // 复核部
        if($me->staff_category == 61)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->whereIn('dk_common__order.appealed_status',[2,9,11,19]);

//            if($me->staff_position == 31)
//            {
//                // 部门总监（多对对）
//                $project_list = DK_Pivot__Department_Project::select('project_id')->where('department_id',$me->department_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 41)
//            {
//                // 团队经理（多对对）
//                $project_list = DK_Pivot__Team_Project::select('project_id')->where('team_id',$me->team_id)->get()->pluck('project_id')->toArray();
//                $query->where('is_published','=',1)->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 61)
//            {
//                // 小组主管（多对对）
//                $staff_ids = DK_Common__Staff::select('id')->where('team_group_id',$me->id)->get()->pluck('id')->toArray();
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->whereIn('staff_id',$staff_ids)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
//            else if($me->staff_position == 99)
//            {
//                // 职员（多对多）
//                $project_list = DK_Pivot__Staff_Project::select('project_id')->where('staff_id',$me->id)->get()->pluck('project_id')->toArray();
//                $query->whereIn('dk_common__order.project_id', $project_list);
//            }
        }

        // 运营部
        if($me->staff_category == 71)
        {
            $query->where('dk_common__order.is_published','=',1);

            if($me->staff_position == 31)
            {
                // 部门总监
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
            }
            else if($me->staff_position == 99)
            {
                // 职员
            }
        }


        $total = $query->count();
//        dd($total);

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 10;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy('dk_common__order.id', "desc");

        if($limit == -1) $list = $query->skip($skip)->take(200)->get();
        else $list = $query->skip($skip)->take($limit)->get();

        $list->load([
            'creator'=>function($query) { $query->select('id','name'); },
//            'owner'=>function($query) { $query->select('id','name'); },
            'inspector'=>function($query) { $query->select('id','name'); },
            'deliverer'=>function($query) { $query->select('id','name'); },
            'client_er'=>function($query) { $query->select('id','name'); },
            'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
            'delivered_project_er'=>function($query) { $query->select('id','name','alias_name'); },
            'delivered_client_er'=>function($query) { $query->select('id','name'); },
            'creator_team_er'=>function($query) { $query->select('id','name'); },
            'creator_team_group_er'=>function($query) { $query->select('id','name'); },
        ]);

//        $list = DK_Common__Order::whereIn('id', $query)
//            ->with([
//                'creator'=>function($query) { $query->select('id','name'); },
//                'owner'=>function($query) { $query->select('id','name'); },
//                'client_er'=>function($query) { $query->select('id','name'); },
//                'inspector'=>function($query) { $query->select('id','name'); },
//                'deliverer'=>function($query) { $query->select('id','name'); },
//                'project_er'=>function($query) { $query->select('id','name','alias_name'); },
//                'team_er',
//                'team_group_er',
//                'department_manager_er',
//                'department_supervisor_er'
//            ])
//            ->orderBy("id", "desc")
//            ->skip($skip)
//            ->take($limit)
//            ->get();




        // 电话号码查询，查询导入数据
        if($me->staff_category != 41)
        {
            if(!empty($post_data['client_phone']))
            {
                $query->where('dk_common__order.client_phone', $post_data['client_phone']);
                $query_import = DK_Common__Order__Import::withTrashed()->select('*')
                    ->with([
                        'delivered_project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                        'delivered_client_er'=>function($query) { $query->select(['id','name']); },
                    ])
                    ->where('client_phone',$post_data['client_phone'])
                    ->where('order_category',(int)$post_data['order_category']);


                // 交付项目
                if(isset($post_data['delivered_project']))
                {
                    $delivered_projectId = intval($post_data['delivered_project']);
                    if(!in_array($delivered_projectId,[-1,0]))
                    {
                        $query_import->where('delivered_project_id', $delivered_projectId);
                    }
                }


                // 交付客户
                if(isset($post_data['delivered_client']))
                {
                    $delivered_clientId = intval($post_data['delivered_client']);
                    if(!in_array($delivered_clientId,[-1,0]))
                    {
                        $query_import->where('delivered_client_id', $delivered_clientId);
                    }
                }

                $import_list = $query_import->get();
                foreach ($import_list as $k => $v)
                {
                    $import_list[$k]->created_type = 9;
                    $import_list[$k]->project_id = 0;
                    $import_list[$k]->is_repeat = 0;
                    $import_list[$k]->client_age = 0;
                    $import_list[$k]->client_name = null;
                    $import_list[$k]->client_type = null;
                    $import_list[$k]->client_intention = null;
                    $import_list[$k]->field_1 = null;
                    $import_list[$k]->location_city = null;
                    $import_list[$k]->description = null;
                    $import_list[$k]->work_shift = null;
                    $import_list[$k]->recording_address_list = null;
                    $import_list[$k]->recording_quality = 0;
                    $import_list[$k]->creator_team_id = 0;
                    $import_list[$k]->creator_team_group_id = 0;
                    $import_list[$k]->inspecting_method = 0;
                    $import_list[$k]->ai_inspected_status = 0;
                    $import_list[$k]->inspected_status = 1;
                    $import_list[$k]->inspected_result = '';
                    $import_list[$k]->delivered_status = 1;
                    $import_list[$k]->delivered_result = '';
                    $import_list[$k]->delivered_at = null;
                    $import_list[$k]->inspector_id = 0;
                    $import_list[$k]->inspected_at = null;
                    $import_list[$k]->published_at = null;
                    $import_list[$k]->api_is_pushed = 0;
                    $import_list[$k]->api_is_pushed_to_vos_data = 0;
                    $import_list[$k]->api_is_pushed_for_cpa = 0;
                }

                $list = $list->merge($import_list);

                $total = $list->count();

            }
        }



        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id,'FNJ2026');

            if($v->creator_id == $me->id)
            {
                $list[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $list[$k]->is_me = 0;
                $v->is_me = 0;
            }

            if(in_array($me->staff_category,[0,1,9]))
            {
            }
            else if(in_array($me->staff_category,[51]))
            {
//                $time = time();
//                if(($v->published_at > 0) && (($time - $v->published_at) > 86400))
                if( ($v->published_at > 0) && ($v->published_at < strtotime("yesterday")) )
                {
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }
            else if(in_array($me->staff_category,[41]))
            {
//                $time = time();
//                if(!$v->is_me || (($v->published_at > 0) && (($time - $v->published_at) > 86400)))
                if($me->staff_position != 31)
                {
                    // 电话两天后不可见
//                    if(!$v->is_me || (($v->published_at > 0) && ($v->published_at < strtotime("yesterday"))))
//                    {
//                        $client_phone = $v->client_phone;
//                        if(is_numeric($client_phone))
//                        {
//                            $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
//                        }
//                    }
                    // 电话不可见
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }

            $list[$k]->rejected_reason_text = '';
            if(!empty($v->rejected_reason))
            {
                // 分割字符串并过滤空值
                $ids = array_filter(explode('-', $v->rejected_reason));

                $reasons = config('dk.common-config.rejected_reason');

                // 使用集合映射并过滤无效ID
                $result = collect($ids)
                    ->map(function ($id) use ($reasons) {
                        return $reasons[$id] ?? null;
                    })
                    ->filter()  // 移除null值
                    ->implode('；');

                $list[$k]->rejected_reason_text = $result . '；';
            }

        }
//        dd($list->toArray());


//        if($me->id > 10000)
//        {
//            $record["creator_id"] = $me->id;
//            $record["record_category"] = 1; // record_category=1 browse/share
//            $record["record_type"] = 1; // record_type=1 browse
//            $record["page_type"] = 1; // page_type=1 default platform
//            $record["page_module"] = 2; // page_module=2 other
//            $record["page_num"] = ($skip / $limit) + 1;
//            $record["open"] = "order-list";
//            $record["from"] = request('from',NULL);
//            $this->record_for_user_visit($record);
//        }


        return datatable_response($list, $draw, $total);
    }
    // 【工单】返回-列表-数据
    public function o1__order__appealed__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

//        $query = DK_Common__Order::withTrashed()->select('dk_common__order.*');
        $query = DK_Common__Order::select('dk_common__order.*')
            ->where('appealed_status','>',0);


        if(in_array($me->staff_category,[41,51,61]))
        {
        }



        if(!empty($post_data['id'])) $query->where('dk_common__order.id', $post_data['id']);
        if(!empty($post_data['remark'])) $query->where('dk_common__order.remark', 'like', "%{$post_data['remark']}%");
        if(!empty($post_data['description'])) $query->where('dk_common__order.description', 'like', "%{$post_data['description']}%");
        if(!empty($post_data['keyword'])) $query->where('dk_common__order.content', 'like', "%{$post_data['keyword']}%");
        if(!empty($post_data['name'])) $query->where('dk_common__order.name', 'like', "%{$post_data['name']}%");

        if(!empty($post_data['client_name'])) $query->where('dk_common__order.client_name', $post_data['client_name']);
        if(!empty($post_data['client_phone'])) $query->where('dk_common__order.client_phone', $post_data['client_phone']);
//        if(!empty($post_data['client_phone'])) $query->where('client_phone', 'like', "%{$post_data['client_phone']}");

        // 发布日期
        if(!empty($post_data['assign'])) $query->where('dk_common__order.published_date', $post_data['assign']);
//        if(!empty($post_data['assign_start'])) $query->where('published_date', '>=', $post_data['assign_start']);
//        if(!empty($post_data['assign_ended'])) $query->where('published_date', '<=', $post_data['assign_ended']);
        if(!empty($post_data['assign_start']) && !empty($post_data['assign_ended']))
        {
            $query->whereDate('dk_common__order.published_date', '>=', $post_data['assign_start']);
            $query->whereDate('dk_common__order.published_date', '<=', $post_data['assign_ended']);
        }
        else if(!empty($post_data['assign_start']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_start']);
        }
        else if(!empty($post_data['assign_ended']))
        {
            $query->where('dk_common__order.published_date', $post_data['assign_ended']);
        }



        // 工单种类 []
        if(isset($post_data['order_category']))
        {
            $order_category = intval($post_data['order_category']);
            if(!in_array($order_category,[-1]))
            {
                $query->where('dk_common__order.order_category', $order_category);
            }
        }

        // 工单类型 []
        if(isset($post_data['item_type']))
        {
            $order_type = intval($post_data['order_type']);
            if(!in_array($order_type,[-1]))
            {
                $query->where('dk_common__order.item_type', $order_type);
            }
        }


        // 创建方式 [人工|导入|api]
        if(isset($post_data['created_type']))
        {
            $created_type = intval($post_data['created_type']);
            if(!in_array($created_type,[-1]))
            {
                $query->where('dk_common__order.created_type', $created_type);
            }
        }

        // 地区
//        if(!empty($post_data['district_city'])) $query->where('location_city', $post_data['district_city']);
//        if(!empty($post_data['district_district'])) $query->where('location_district', $post_data['district_district']);
        if(!empty($post_data['location_city']))
        {
            if(!in_array($post_data['location_city'],[-1]))
            {
                $query->where('dk_common__order.location_city', $post_data['location_city']);
            }
        }
        if(!empty($post_data['location_district']))
        {
            if(!in_array($post_data['location_district'],[-1]))
            {
//                $query->where('dk_common__order.location_district', $post_data['location_district']);
                $query->whereIn('dk_common__order.location_district', $post_data['location_district']);
            }
        }


        // 部门
        if(!empty($post_data['department']))
        {
            $department_id_int = intval($post_data['department']);
            if(!in_array($department_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_department_id', $department_id_int);
            }
        }

        // 团队-单选
//        if(!empty($post_data['team']))
//        {
//            $team = intval($post_data['team']);
//            if(!in_array($team,[-1,0]))
//            {
//                $query->where('dk_common__order.creator_team_id', $team);
//            }
//        }
        // 团队-多选
        if(!empty($post_data['team_list']) && count($post_data['team_list']) > 0)
        {
            $query->whereIn('dk_common__order.creator_team_id', $post_data['team_list']);
        }


        // 员工
        if(!empty($post_data['staff']))
        {
            $staff_id_int = intval($post_data['staff']);
            if(!in_array($staff_id_int,[-1,0]))
            {
                $query->where('dk_common__order.creator_id', $staff_id_int);
            }
        }

        // 质检员
        if(!empty($post_data['inspector']))
        {
            $inspector_id_int = intval($post_data['inspector']);
            if(!in_array($inspector_id_int,[-1,0]))
            {
                $query->where('dk_common__order.inspector_id', $inspector_id_int);
            }
        }


        // 项目
        if(isset($post_data['project']))
        {
            $project = intval($post_data['project']);
            if(!in_array($project,[-1,0]))
            {
                $query->where('dk_common__order.project_id', $project);
            }
        }


        // 申诉状态
        if(!empty($post_data['appealed_status']))
        {
            $appealed_status = $post_data['appealed_status'];
            if(in_array($appealed_status,config('dk.common-config.appealed_status')))
            {
                if($appealed_status == '已申诉')
                {
                    $query->where('dk_common__order.appealed_status', '>', 0);
                }
                else if($appealed_status == '申诉申请')
                {
                    $query->where('dk_common__order.appealed_status', 1);
                }
                else if($appealed_status == '申诉中')
                {
                    $query->where('dk_common__order.appealed_status', 2);
                }
                else if($appealed_status == '申诉驳回')
                {
                    $query->where('dk_common__order.appealed_status', 7);
                }
                else if($appealed_status == '申诉结束')
                {
                    $query->whereIn('dk_common__order.appealed_status', [9,11,19]);
                }
                else if($appealed_status == '申诉成功')
                {
                    $query->where('dk_common__order.appealed_status', 11);
                }
                else if($appealed_status == '申诉失败')
                {
                    $query->where('dk_common__order.appealed_status', 19);
                }
            }
        }


        // 客服部
        if($me->staff_category == 41)
        {
            if($me->staff_position == 31)
            {
                // 部门总监
                $query->where('creator_department_id',$me->department_id);
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
                $query->where('creator_team_id',$me->team_id);
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
                $query->where('creator_team_id',$me->team_id);
                $query->where('creator_team_group_id',$me->team_group_id);
                $query->where('creator_team_group_id','>',0);
            }
            else if($me->staff_position == 99)
            {
                // 职员
                $query->where('creator_id', $me->id);
            }
        }

        // 质检部
        if($me->staff_category == 51)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->where('dk_common__order.is_published','=',1);
        }

        // 复核部
        if($me->staff_category == 61)
        {
            $query->where('dk_common__order.created_type','=',1);
            $query->whereIn('dk_common__order.appealed_status',[2,9,11,19]);
        }

        // 运营部
        if($me->staff_category == 71)
        {
            $query->where('dk_common__order.is_published','=',1);

            if($me->staff_position == 31)
            {
                // 部门总监
            }
            else if($me->staff_position == 41)
            {
                // 团队经理
            }
            else if($me->staff_position == 61)
            {
                // 小组主管
            }
            else if($me->staff_position == 99)
            {
                // 职员
            }
        }


        $total = $query->count();
//        dd($total);

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 10;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy('dk_common__order.id', "desc");

        if($limit == -1) $list = $query->skip($skip)->take(200)->get();
        else $list = $query->skip($skip)->take($limit)->get();

        $list->load([
            'creator'=>function($query) { $query->select('id','name'); },
            'inspector'=>function($query) { $query->select('id','name'); },
            'appealed_handler'=>function($query) { $query->select('id','name'); },
            'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
            'creator_team_er'=>function($query) { $query->select('id','name'); },
            'creator_team_group_er'=>function($query) { $query->select('id','name'); },
        ]);


        foreach ($list as $k => $v)
        {
//            $list[$k]->encode_id = encode($v->id);

            if($v->rejected_reason)
            {
                $rejected_reason_arr = explode("-", $v->rejected_reason);
//                $list[$k]->rejected_reason_arr = json_encode(explode("-", $v->rejected_reason));
                $list[$k]->rejected_reason_arr = array_intersect_key(
                    config('dk.common-config.rejected_reason'),
                    array_flip($rejected_reason_arr)
                );
            }

            if($v->creator_id == $me->id)
            {
                $list[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $list[$k]->is_me = 0;
                $v->is_me = 0;
            }

            if(in_array($me->staff_category,[0,1,9]))
            {
            }
            else if(in_array($me->staff_category,[51]))
            {
//                $time = time();
//                if(($v->published_at > 0) && (($time - $v->published_at) > 86400))
                if( ($v->published_at > 0) && ($v->published_at < strtotime("yesterday")) )
                {
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }
            else if(in_array($me->staff_category,[41]))
            {
//                $time = time();
//                if(!$v->is_me || (($v->published_at > 0) && (($time - $v->published_at) > 86400)))
                if($me->staff_position != 31)
                {
                    // 电话两天后不可见
//                    if(!$v->is_me || (($v->published_at > 0) && ($v->published_at < strtotime("yesterday"))))
//                    {
//                        $client_phone = $v->client_phone;
//                        if(is_numeric($client_phone))
//                        {
//                            $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
//                        }
//                    }
                    // 电话不可见
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }

        }
//        dd($list->toArray());


//        if($me->id > 10000)
//        {
//            $record["creator_id"] = $me->id;
//            $record["record_category"] = 1; // record_category=1 browse/share
//            $record["record_type"] = 1; // record_type=1 browse
//            $record["page_type"] = 1; // page_type=1 default platform
//            $record["page_module"] = 2; // page_module=2 other
//            $record["page_num"] = ($skip / $limit) + 1;
//            $record["open"] = "order-list";
//            $record["from"] = request('from',NULL);
//            $this->record_for_user_visit($record);
//        }


        return datatable_response($list, $draw, $total);
    }
    // 【工单】获取 GET
    public function o1__order__item_get($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->staff_category,[0,1,9,41,51,61,71])) return response_error([],"你没有操作权限！");

        $operate = $post_data["operate"];
        if($operate != 'item-get') return response_error([],"参数[operate]有误！");
        $item_id = $post_data["item_id"];
        $id = decode($item_id,'FNJ2026');
        if(!$id) return response_error([],"参数[ID]有误.！");
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $response = $this->commonRepository->o1__order__get__ai_converted_result($id);

        $item = DK_Common__Order::withTrashed()
            ->with([
                'owner'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name','alias_name'); },
            ])
            ->find($id);
        if(!$item) return response_error([],"不存在警告，请刷新页面重试！");

        if(in_array($me->staff_category,[0,1,9]))
        {
        }
        else if(in_array($me->staff_category,[51,61]))
        {
            if( ($item->published_at > 0) && ($item->published_at < strtotime("yesterday")) )
            {
                $client_phone = $item->client_phone;
                $item->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
            }
        }
        else if(in_array($me->staff_category,[41]))
        {
            if($me->staff_position != 31)
            {
                // 电话两天后不可见
//                if(!($item->creator_id == $me->id) || (($item->published_at > 0) && ($item->published_at < strtotime("yesterday"))))
//                {
//                    $client_phone = $item->client_phone;
//                    if(is_numeric($client_phone))
//                    {
//                        $item->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
//                    }
//                }
                // 电话不可见
                $client_phone = $item->client_phone;
                $item->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
            }

            if($me->staff_position == 31)
            {
                if($item->creator_department_id != $me->department_id)
                {
                    return response_error([],"该【工单】不是您部门的！");
                }
            }
            else if($me->staff_position == 41)
            {
                if($item->creator_team_id != $me->team_id)
                {
                    return response_error([],"该【工单】不是您团队的！");
                }
            }
            else if($me->staff_position == 61)
            {
                if($item->creator_team_group_id != $me->team_group_id)
                {
                    return response_error([],"该【工单】不是您小组的！");
                }
            }
            else if($me->staff_position == 99)
            {
                if($item->creator_id != $me->id)
                {
                    return response_error([],"该【工单】不是你的！");
                }
            }
            else
            {
                return response_error([],"职位有误！");
            }
        }

        return response_success($item,"");
    }
    // 【工单】保存 SAVE
    public function o1__order__item_save($post_data)
    {
//        dd($post_data);
        $fields = [
            'operate' => 'required',
            'work_shift' => 'required',
            'project_id' => 'required|numeric|min:1',
            'client_name' => 'required',
            'client_phone' => 'required',
            'client_age' => 'required',
//            'client_phone' => 'required|numeric',
//            'client_intention' => 'required',
//            'field_1' => 'required',
            'location_city' => 'required',
            'location_district' => 'required',
            'description' => 'required',
        ];
        $messages = [
            'operate.required' => 'operate.required.',
            'work_shift.required' => '请选择班次！',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'client_name.required' => '请填写客户信息！',
            'client_phone.required' => '请填写客户电话！',
            'client_age.required' => '请选择客户年龄！',
//            'client_phone.numeric' => '客户电话格式有误！',
//            'client_type.required' => '请选择患者类型！',
//            'client_intention.required' => '请选择客户意向！',
            'location_city.required' => '请选择城市！',
            'location_district.required' => '请选择行政区！',
            'description.required' => '请输入通话小结！',
        ];

        $orderCategory = $post_data['order_category'];

        if ($orderCategory == 1)
        {
            $fields['client_intention'] = 'required';
            $fields['client_type'] = 'required';
            $fields['field_1'] = 'required';
            $messages['client_intention.required'] = '请选择客户意向！';
            $messages['client_type.required'] = '请选择患者类型！';
            $messages['field_1.required'] = '请选择牙齿数量！';
        }
        else if ($orderCategory == 11)
        {
            $fields['field_1'] = 'required';
            $messages['field_1.required'] = '请选择品类！';
        }
        else if ($orderCategory == 31)
        {
            $fields['field_1'] = 'required';
            $messages['field_1.required'] = '请选择品类！';
        }

        $v = Validator::make($post_data, $fields, $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];

        if(!empty($location_city) && !empty($location_district))
        {
        }
        else
        {
            if(!empty($custom_location_city) && !empty($custom_location_district))
            {
            }
            else return response_error([],"请选择城市和区域！");
        }
//        dd($custom_location_city.$custom_location_district);


        $this->get_me();
        $me = $this->me;
        $me->load([
            'team_er'=>function($query){ $query->select('id','name','api_exclusive_type'); }
        ]);

        if(isset($me->team_er) && $me->team_er->api_exclusive_type == 99)
        {
            $recording_address = $post_data["recording_address"];
            if(!empty($recording_address))
            {
                $result = audioExists($recording_address);
                if ($result['exists'])
                {
//                    if($result['is_audio'])
//                    {
                        $file = [];
                        $file[] = $recording_address;
                        $post_data["recording_address_list"] = json_encode($file);
                        $post_data["created_source"] = 99;
//                    }
//                    else return response_error([],"录音地址指向不是音频文件！");
                }
                else return response_error([],"录音地址音频不存在！");
            }
            else return response_error([],"录音地址不能为空！");
        }


        // 判断用户操作权限
//        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");
//
//        $me->load(['team_er','team_group_er']);


        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            // 电话号码必须为11位整数
            if(preg_match('/^1\d{10}$/', $post_data['client_phone']) === 1)
            {
            }
            else return response_error([],"电话号码非法！");


            $mine = new DK_Common__Order;
//            $post_data["order_category"] = 1;
            $post_data["active"] = 1;
            $post_data["creator_id"] = $me->id;
            $post_data["creator_company_id"] = $me->company_id;
            $post_data["creator_department_id"] = $me->department_id;
            $post_data["creator_team_id"] = $me->team_id;
            $post_data["creator_team_sub_id"] = $me->team_sub_id;
            $post_data["creator_team_group_id"] = $me->team_group_id;
            $post_data["creator_team_unit_id"] = $me->team_unit_id;

        }
        else if($operate_type == 'edit') // 编辑
        {
            $mine = DK_Common__Order::find($operate_id);
            if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");

            // 电话号码必须为11位整数
            if(preg_match('/^1\d{10}$/', $mine->client_phone) === 1)
            {
            }
            else return response_error([],"电话号码非法！");


            if(in_array($me->staff_category,[41]) && in_array($me->staff_position,[99]) && $mine->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");
            if(in_array($me->staff_category,[41]) && in_array($me->staff_position,[61]) && $mine->creator_team_group_id != $me->team_group_id) return response_error([],"该【工单】不是你们小组的，你不能操作！");
            if(in_array($me->staff_category,[41]) && in_array($me->staff_position,[41]) && $mine->creator_team_id != $me->team_id) return response_error([],"该【工单】不是你们团队的，你不能操作！");
        }
        else return response_error([],"参数有误！");

//        $post_data['is_repeat'] = $is_repeat;

        if(!in_array($me->staff_category,[0,1,9]))
        {
            if(!empty($post_data['project_id']))
            {
                $project = DK_Common__Project::where(['active'=>1,'item_status'=>1])->find($post_data['project_id']);
                if(!$project) return response_error([],"选择【项目】不存在，刷新页面重试！");

                $team_project = DK_Pivot__Team_Project::where(['project_id'=>$post_data['project_id'],'team_id'=>$me->team_id])->first();
                if(!$team_project) return response_error([],"未分配该团队【项目】权限，刷新页面重试！");

                $team_project = DK_Pivot__Department_Project::where(['project_id'=>$post_data['project_id'],'department_id'=>$me->department_id])->first();
                if(!$team_project) return response_error([],"部门没有【项目】权限，刷新页面重试！");
            }
        }




        // 判断行政区与城市是否匹配
        $city = DK_Common__Location::where('location_city',$post_data['location_city'])->first();
        if($city)
        {
            $location_district_list = explode("-", $city->location_district);
            if(!in_array($post_data['location_district'],$location_district_list))
            {
                return response_error([],"工单所选【区域】不存在！");
            }
        }
        else return response_error([],"工单所选【城市】不存在！");




        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if(!empty($post_data['custom']))
            {
                $post_data['custom'] = json_encode($post_data['custom']);
            }

            // 指派日期
            if(!empty($post_data['assign_date']))
            {
                $post_data['assign_time'] = strtotime($post_data['assign_date']);
            }
//            else $post_data['assign_time'] = 0;



            $mine_data = $post_data;
            unset($mine_data['operate']);
            unset($mine_data['operate_id']);
            unset($mine_data['operate_category']);
            unset($mine_data['operate_type']);
            unset($mine_data["recording_address"]);

            // 版本2 api推送数据需先编辑转为人工单
            if($operate_type == 'edit')
            {
                $mine_data['created_type'] = 1;
                unset($mine_data['client_phone']);
            }

//            $mine_data['team_id'] = $me->team_id;
//            $mine_data['team_group_id'] = $me->team_group_id;
//            if($me->team_er) $mine_data['department_manager_id'] = $me->team_er->leader_id;
//            if($me->team_group_er) $mine_data['department_supervisor_id'] = $me->team_group_er->leader_id;
//
//            if(!empty($custom_location_city) && !empty($custom_location_district))
//            {
//                $mine_data['location_city'] = $custom_location_city;
//                $mine_data['location_district'] = $custom_location_district;
//            }


//            $mine_data['client_phone'] = ltrim($mine_data['client_phone'], '0');
            $mine_data['description'] = trim($mine_data['description']);

            $bool = $mine->fill($mine_data)->save();
            if($bool)
            {
            }
            else throw new Exception("insert--order--fail");

            DB::commit();
            return response_success(['id'=>$mine->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】【口腔】保存 SAVE
    public function o1__order_dental__item_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'client_name.required' => '请填写客户信息！',
            'client_phone.required' => '请填写客户电话！',
//            'client_phone.numeric' => '客户电话格式有误！',
            'client_type.required' => '请患者类型！',
            'client_intention.required' => '请选择客户意向！',
            'field_1.required' => '请选择牙齿数量！',
            'field_2.required' => '请选择班次！',
//            'location_city.required' => '请选择城市！',
//            'location_district.required' => '请选择行政区！',
            'description.required' => '请输入通话小结！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'project_id' => 'required|numeric|min:1',
            'client_name' => 'required',
            'client_phone' => 'required',
//            'client_phone' => 'required|numeric',
            'client_type' => 'required',
            'client_intention' => 'required',
            'teeth_count' => 'required',
            'field_2' => 'required',
//            'location_city' => 'required',
//            'location_district' => 'required',
            'description' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];


        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");

//        $me->load(['team_er','team_group_er']);


        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            $mine = new DK_Common__Order;
            $post_data["order_category"] = 1;
            $post_data["active"] = 1;
            $post_data["creator_id"] = $me->id;

            $post_data["creator_company_id"] = $me->company_id;
            $post_data["creator_department_id"] = $me->department_id;
            $post_data["creator_team_id"] = $me->team_id;
//            $post_data["creator_sub_team_id"] = $me->sub_team_id;
            $post_data["creator_team_group_id"] = $me->team_group_id;

//            $mine_data['team_id'] = $me->team_id;
//            $mine_data['creator_team_group_id'] = $me->team_group_id;
//            if($me->team_er) $mine_data['department_manager_id'] = $me->team_er->leader_id;
//            if($me->team_group_er) $mine_data['department_supervisor_id'] = $me->team_group_er->leader_id;

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->count("*");
        }
        else if($operate_type == 'edit') // 编辑
        {
            $mine = DK_Common__Order::find($operate_id);
            if(!$mine) return response_error([],"该工单不存在，刷新页面重试！");

            if(in_array($me->user_type,[84,88]) && $mine->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->where('id','<>',$operate_id)->count("*");
        }
        else return response_error([],"参数有误！");

//        $post_data['is_repeat'] = $is_repeat;

        if(!empty($post_data['project_id']))
        {
            $project = DK_Common__Project::where(['active'=>1,'item_status'=>1])->find($post_data['project_id']);
            if(!$project) return response_error([],"选择【项目】不存在，刷新页面重试！");
        }




        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $mine_data = $post_data;

            unset($mine_data['operate']);
            unset($mine_data['operate_id']);
            unset($mine_data['operate_category']);
            unset($mine_data['operate_type']);

            $mine_data['client_phone'] = ltrim($mine_data['client_phone'], '0');

            $bool = $mine->fill($mine_data)->save();
            if($bool)
            {
            }
            else throw new Exception("insert--order--fail");

            DB::commit();
            return response_success(['id'=>$mine->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】【医美】保存 SAVE
    public function o1__order_aesthetic__item_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'client_name.required' => '请填写客户信息！',
            'client_phone.required' => '请填写客户电话！',
//            'client_phone.numeric' => '客户电话格式有误！',
//            'client_type.required' => '请患者类型！',
//            'client_intention.required' => '请选择客户意向！',
            'field_1.required' => '请选择品类！',
            'field_2.required' => '请选择班次！',
//            'location_city.required' => '请选择城市！',
//            'location_district.required' => '请选择行政区！',
            'description.required' => '请输入通话小结！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'project_id' => 'required|numeric|min:1',
            'client_name' => 'required',
            'client_phone' => 'required',
//            'client_phone' => 'required|numeric',
//            'client_type' => 'required',
//            'client_intention' => 'required',
            'field_1' => 'required',
            'field_2' => 'required',
//            'location_city' => 'required',
//            'location_district' => 'required',
            'description' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];

        if(!empty($location_city) && !empty($location_district))
        {
        }
        else
        {
            if(!empty($custom_location_city) && !empty($custom_location_district))
            {
            }
            else return response_error([],"请选择城市和区域！");
        }
//        dd($custom_location_city.$custom_location_district);


        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");

//        $me->load(['team_er','team_group_er']);


        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            $mine = new DK_Common__Order;
            $post_data["order_category"] = 11;
            $post_data["active"] = 1;
            $post_data["creator_id"] = $me->id;

            $post_data["creator_company_id"] = $me->company_id;
            $post_data["creator_department_id"] = $me->department_id;
            $post_data["creator_team_id"] = $me->team_id;
//            $post_data["creator_sub_team_id"] = $me->sub_team_id;
            $post_data["creator_team_group_id"] = $me->team_group_id;

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->count("*");
        }
        else if($operate_type == 'edit') // 编辑
        {
            $mine = DK_Common__Order::find($operate_id);
            if(!$mine) return response_error([],"该工单不存在，刷新页面重试！");

            if(in_array($me->user_type,[84,88]) && $mine->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->where('id','<>',$operate_id)->count("*");
        }
        else return response_error([],"参数有误！");

//        $post_data['is_repeat'] = $is_repeat;

        if(!empty($post_data['project_id']))
        {
            $project = DK_Common__Project::where(['active'=>1,'item_status'=>1])->find($post_data['project_id']);
            if(!$project) return response_error([],"选择【项目】不存在，刷新页面重试！");
        }



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if(!empty($post_data['custom']))
            {
                $post_data['custom'] = json_encode($post_data['custom']);
            }

            // 指派日期
            if(!empty($post_data['assign_date']))
            {
                $post_data['assign_time'] = strtotime($post_data['assign_date']);
            }
//            else $post_data['assign_time'] = 0;



            $mine_data = $post_data;
            $mine_data['creator_team_id'] = $me->team_id;
            $mine_data['creator_team_group_id'] = $me->team_group_id;
            if($me->team_er) $mine_data['department_manager_id'] = $me->team_er->leader_id;
            if($me->team_group_er) $mine_data['department_supervisor_id'] = $me->team_group_er->leader_id;

            if(!empty($custom_location_city) && !empty($custom_location_district))
            {
                $mine_data['location_city'] = $custom_location_city;
                $mine_data['location_district'] = $custom_location_district;
            }

            unset($mine_data['operate']);
            unset($mine_data['operate_id']);
            unset($mine_data['operate_category']);
            unset($mine_data['operate_type']);

            $mine_data['client_phone'] = ltrim($mine_data['client_phone'], '0');

            $bool = $mine->fill($mine_data)->save();
            if($bool)
            {
//                if(!empty($post_data['circle_id']))
//                {
//                    $circle_data['order_id'] = $mine->id;
//                    $circle_data['creator_id'] = $me->id;
//                    $circle->pivot_order_list()->attach($circle_data);  //
////                    $circle->pivot_order_list()->syncWithoutDetaching($circle_data);  //
//                }
            }
            else throw new Exception("insert--order--fail");

            DB::commit();
            return response_success(['id'=>$mine->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】【二奢】保存 SAVE
    public function o1__order_luxury__item_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'client_name.required' => '请填写客户信息！',
            'client_phone.required' => '请填写客户电话！',
//            'client_phone.numeric' => '客户电话格式有误！',
//            'client_type.required' => '请患者类型！',
//            'client_intention.required' => '请选择客户意向！',
            'field_1.required' => '请选择品类！',
            'field_2.required' => '请选择班次！',
//            'location_city.required' => '请选择城市！',
//            'location_district.required' => '请选择行政区！',
            'description.required' => '请输入通话小结！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'project_id' => 'required|numeric|min:1',
            'client_name' => 'required',
            'client_phone' => 'required',
//            'client_phone' => 'required|numeric',
//            'client_type' => 'required',
//            'client_intention' => 'required',
            'field_1' => 'required',
            'field_2' => 'required',
//            'location_city' => 'required',
//            'location_district' => 'required',
            'description' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];

        if(!empty($location_city) && !empty($location_district))
        {
        }
        else
        {
            if(!empty($custom_location_city) && !empty($custom_location_district))
            {
            }
            else return response_error([],"请选择城市和区域！");
        }
//        dd($custom_location_city.$custom_location_district);


        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");

        $me->load(['team_er','team_group_er']);


        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            $mine = new DK_Common__Order;
            $post_data["order_category"] = 31;
            $post_data["active"] = 1;
            $post_data["creator_id"] = $me->id;

            $post_data["creator_company_id"] = $me->company_id;
            $post_data["creator_department_id"] = $me->department_id;
            $post_data["creator_team_id"] = $me->team_id;
//            $post_data["creator_sub_team_id"] = $me->sub_team_id;
            $post_data["creator_team_group_id"] = $me->team_group_id;

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->count("*");
        }
        else if($operate_type == 'edit') // 编辑
        {
            $mine = DK_Common__Order::find($operate_id);
            if(!$mine) return response_error([],"该工单不存在，刷新页面重试！");

            if(in_array($me->user_type,[84,88]) && $mine->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");

//            $is_repeat = DK_Common__Order::where('client_phone',$post_data['client_phone'])->where('project_id',$post_data['project_id'])->where('id','<>',$operate_id)->count("*");
        }
        else return response_error([],"参数有误！");

//        $post_data['is_repeat'] = $is_repeat;

        if(!empty($post_data['project_id']))
        {
            $project = DK_Common__Project::where(['active'=>1,'item_status'=>1])->find($post_data['project_id']);
            if(!$project) return response_error([],"选择【项目】不存在，刷新页面重试！");
        }



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if(!empty($post_data['custom']))
            {
                $post_data['custom'] = json_encode($post_data['custom']);
            }

            // 指派日期
            if(!empty($post_data['assign_date']))
            {
                $post_data['assign_time'] = strtotime($post_data['assign_date']);
            }
//            else $post_data['assign_time'] = 0;



            $mine_data = $post_data;
            $mine_data['creator_team_id'] = $me->team_id;
            $mine_data['creator_team_group_id'] = $me->team_group_id;
            if($me->team_er) $mine_data['department_manager_id'] = $me->team_er->leader_id;
            if($me->team_group_er) $mine_data['department_supervisor_id'] = $me->team_group_er->leader_id;

            if(!empty($custom_location_city) && !empty($custom_location_district))
            {
                $mine_data['location_city'] = $custom_location_city;
                $mine_data['location_district'] = $custom_location_district;
            }

            unset($mine_data['operate']);
            unset($mine_data['operate_id']);
            unset($mine_data['operate_category']);
            unset($mine_data['operate_type']);

            $mine_data['client_phone'] = ltrim($mine_data['client_phone'], '0');

            $bool = $mine->fill($mine_data)->save();
            if($bool)
            {
//                if(!empty($post_data['circle_id']))
//                {
//                    $circle_data['order_id'] = $mine->id;
//                    $circle_data['creator_id'] = $me->id;
//                    $circle->pivot_order_list()->attach($circle_data);  //
////                    $circle->pivot_order_list()->syncWithoutDetaching($circle_data);  //
//                }
            }
            else throw new Exception("insert--order--fail");

            DB::commit();
            return response_success(['id'=>$mine->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }



    // 【工单】保存-导入-数据
    public function o1__order_dental__import__for__outer($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
//            'project_id' => 'required|numeric|min:1',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,41,71])) return response_error([],"你没有操作权限！");


//        $project_id = $post_data['project_id'];

        // 单文件
        if(!empty($post_data["excel-file"]))
        {

//            $result = upload_storage($post_data["attachment"]);
//            $result = upload_storage($post_data["attachment"], null, null, 'assign');
            $result = upload_file_storage($post_data["excel-file"],null,'dk/unique/attachment','');
            if($result["result"])
            {
//                $mine->attachment_name = $result["name"];
//                $mine->attachment_src = $result["local"];
//                $mine->save();
                $attachment_file = storage_resource_path($result["local"]);

                $data = Excel::load($attachment_file, function($reader) {

//                  $reader->takeColumns(3);
                    $reader->limitColumns(12);

//                  $reader->takeRows(1000);
                    $reader->limitRows(200);

//                  $reader->ignoreEmpty();

//                  $data = $reader->all();
//                  $data = $reader->toArray();

                })->get()->toArray();

                $order_data = [];
                foreach($data as $key => $value)
                {
                    if(is_numeric($value['client_phone']))
                    {
                        $temp_date['project_name'] = isset($value['project_name']) ? trim($value['project_name']) : '';
                        if($temp_date['project_name'])
                        {
                            $project = DK_Common__Project::where('name',$temp_date['project_name'])->first();
                            if($project) $temp_date['project_id'] = $project->id;
                            else $temp_date['project_id'] = 0;
                        }

                        $temp_date['client_name'] = !empty($value['client_name']) ? trim($value['client_name']) : '';
                        $temp_date['client_phone'] = $value['client_phone'];

                        // 客户意愿
                        if(!empty($value['client_intention']))
                        {
                            $client_intention = trim($value['client_intention']);
                            if(array_key_exists($client_intention,config('dk.common-config.client_intention')))
                            {
                                $temp_date['client_intention'] = $client_intention;
                            }
                            else $temp_date['client_intention'] = 'B类';
                        }
                        else  $temp_date['client_intention'] = 'B类';

                        // 类型
                        if(!empty($value['client_type']))
                        {
                            $client_type = trim($value['client_type']);
                            $key = array_search($client_type, config('dk.common-config.dental_type'));
                            if($key) $temp_date['client_type'] = $key;
                            else $temp_date['client_type'] = 1;
                        }
                        else $temp_date['client_type'] = 1;

                        // 牙齿数量
                        if(!empty($value['teeth_count']))
                        {
                            $teeth_count = trim($value['teeth_count']);
                            $key = array_search($teeth_count, config('dk.common-config.teeth_count'));
                            if($key) $temp_date['teeth_count'] = $key;
                            else $temp_date['teeth_count'] = 1;
                        }
                        else $temp_date['teeth_count'] = 1;


                        $temp_date['location_city'] = !empty($value['location_city']) ? trim($value['location_city']) : '';
                        $temp_date['location_district'] = !empty($value['location_district']) ? trim($value['location_district']) : '';

                        $recording_address = !empty($value['recording_address']) ? trim($value['recording_address']) : '';
                        if($recording_address)
                        {
                            $file = [];
                            $file[] = $recording_address;
                            $temp_date["recording_address_list"] = json_encode($file);
                        }
                        else $temp_date['recording_address_list'] = null;

                        $temp_date['description'] = !empty($value['description']) ? trim($value['description']) : '';

                        $order_data[] = $temp_date;
                    }
                }

                // 启动数据库事务
                DB::beginTransaction();
                try
                {
                    foreach($order_data as $key => $value)
                    {
                        $order = new DK_Common__Order;

                        $order->order_category = 1;
                        $order->creator_id = $me->id;
                        $order->created_type = 1;
                        $order->created_source = 99;

                        $order->creator_company_id = $me->company_id;
                        $order->creator_department_id = $me->department_id;
                        $order->creator_team_id = $me->team_id;
                        $order->creator_team_group_id = $me->team_group_id;

//                        $order->inspected_status = 1;
//                        $order->inspected_result = '通过';

                        $order->project_id = $value['project_id'];

                        $order->client_name = $value['client_name'];
                        $order->client_phone = $value['client_phone'];

                        $order->client_intention = $value['client_intention'];
                        $order->client_type = $value['client_type'];
                        $order->field_1 = $value['teeth_count'];  // 牙齿数量

                        $order->work_shift = 1;

                        $order->location_city = $value['location_city'];
                        $order->location_district = $value['location_district'];

                        $order->recording_address_list = $value['recording_address_list'];
                        $order->description = $value['description'];


//                        $order->is_published = 1;
//                        $order->published_at = time();

                        $bool = $order->save();
                        if(!$bool) throw new Exception("DK_Common__Order--insert--fail");
                    }

                    DB::commit();
                    return response_success(['count'=>count($order_data)]);
                }
                catch (Exception $e)
                {
                    DB::rollback();
                    $msg = '操作失败，请重试！';
                    $msg = $e->getMessage();
//                    exit($e->getMessage());
                    return response_fail([],$msg);
                }
            }
            else return response_error([],"upload--attachment--fail");
        }
        else return response_error([],"清选择Excel文件！");


    }


    // 【工单】导入
    public function o1__order__import__by_txt($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'client_id.required' => '请选择客户！',
            'client_id.numeric' => '选择客户参数有误！',
            'client_id.min' => '请选择客户！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'project_id' => 'required|numeric|min:0',
            'client_id' => 'required|numeric|min:0',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $time = time();
        $date = date('Y-m-d');

        $this->get_me();
        $me = $this->me;

        if(!in_array($me->staff_category,[0,1,9])) return response_error([],"你没有操作权限！");

        $project_id = $post_data['project_id'];
        $client_id = $post_data['client_id'];
        if($project_id > 0 || $client_id > 0)
        {
        }
        else return response_error([],"项目和客户必须选择一个！");

        $order_category = 0;

        if($project_id > 0)
        {
            $project = DK_Common__Project::find($project_id);
            if($project)
            {
                $order_category = $project->project_category;
            }
            else response_error([],"该【项目】不存在！");
        }
        else
        {
            if($client_id > 0)
            {
                $client = DK_Common__Client::find($client_id);
                if($client)
                {
                    $order_category = $client->client_category;
                }
                else response_error([],"该【项目】不存在！");
            }
        }

        // 单文件
        if(!empty($post_data["txt-file"]))
        {

//            $result = upload_storage($post_data["attachment"]);
//            $result = upload_storage($post_data["attachment"], null, null, 'assign');
            $result = upload_file_storage($post_data["txt-file"],null,'dk/unique/attachment','');
            if($result["result"])
            {
//                $mine->attachment_name = $result["name"];
//                $mine->attachment_src = $result["local"];
//                $mine->save();
                $attachment_file = storage_resource_path($result["local"]);

                $file_data = file($attachment_file);

                $collection = collect($file_data)->map(function ($line) {
                    return trim($line);
                });
                $chunks = $collection->chunk(500);
                $chunks = $chunks->toArray();
//                dd($chunks);

                $insert_data = [];
                foreach($chunks as $key => $value)
                {
                    $data = [];
                    foreach($value as $v)
                    {
                        if(is_numeric(trim($v)))
                        {
                            $data[] = [
                                'creator_id'=>$me->id,
//                                'created_type'=>9,
                                'client_phone'=>trim($v),
                                'order_category'=>$order_category,
                                'delivered_client_id'=>$client_id,
                                'delivered_project_id'=>$project_id,
//                                'is_published'=>1,
//                                'published_date'=>$date,
//                                'inspected_status'=>1,
//                                'inspected_result'=>'通过',
                                'created_date'=>$date,
                                'created_at'=>$time
                            ];
                        }
                    }
                    $insert_data[] = $data;
                };



                // 启动数据库事务
                DB::beginTransaction();
                try
                {
                    foreach($insert_data as $insert_value)
                    {
                        $modal_order = new DK_Common__Order__Import;
                        $bool = $modal_order->insert($insert_value);

                        if(!$bool) throw new Exception("DK_Common__Order--insert--fail");
                    }

                    DB::commit();
                    return response_success(['count'=>$collection->count()]);
                }
                catch (Exception $e)
                {
                    DB::rollback();
                    $msg = '操作失败，请重试！';
                    $msg = $e->getMessage();
//                    exit($e->getMessage());
                    return response_fail([],$msg);
                }
            }
            else return response_error([],"attachment-file--upload--fail");
        }
        else return response_error([],"清选择txt文件！");

    }




    // 【工单】【操作记录】返回-列表-数据
    public function o1__order__item_operation_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = DK_Common__Order__Operation_Record::withTrashed()->select('*')
            ->with([
                'creator'=>function($query) { $query->select(['id','name']); },
            ])
            ->where(['order_id'=>$id]);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);

        if(!empty($post_data['name'])) $query->where('name', 'like', "%{$post_data['name']}%");


        if(in_array($me->staff_category,[41,51,61]))
        {
            $query->whereIn('operate_category',[1,11,41]);
            $query->whereIn('operate_type',[1,2,3,9,11,12,51,61,69]);
        }


        $total = $query->count();

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->get();

        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id);

            if($v->owner_id == $me->id) $list[$k]->is_me = 1;
            else $list[$k]->is_me = 0;
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }
    // 【工单】【交付记录】返回-列表-数据
    public function o1__order__item_delivery_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $order = DK_Common__Order::select('*')->find($id);
//        dd($order->client_phone);

        $order_list = DK_Common__Order::select('*')
            ->with([
                'project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                'delivered_project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                'delivered_client_er'=>function($query) { $query->select(['id','name']); },
            ])
            ->where('client_phone',$order->client_phone)
            ->where('id','<>',$id)
            ->where('is_published','=',1)
            ->where('order_category',$order->order_category)
            ->get();

        $import_list = DK_Common__Order__Import::select('*')
            ->with([
                'delivered_project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                'delivered_client_er'=>function($query) { $query->select(['id','name']); },
            ])
            ->where('client_phone',$order->client_phone)
            ->where('order_category',$order->order_category)
            ->get();

        $delivery_list = DK_Common__Delivery::select('*')
            ->with([
                'original_project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                'project_er'=>function($query) { $query->select(['id','name','alias_name']); },
                'client_er'=>function($query) { $query->select(['id','name']); },
            ])
            ->where('client_phone',$order->client_phone)
            ->get();


        $draw = isset($post_data['draw']) ? $post_data['draw'] : 0;
        $skip = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        $list = [];
        foreach ($order_list as $k => $v)
        {
            $v->item_type = "order";
            $list[] = $v;
        }
        foreach ($import_list as $k => $v)
        {
            $v->item_type = "import";
            $list[] = $v;
        }
        foreach ($delivery_list as $k => $v)
        {
            $v->item_type = "delivery";
            $list[] = $v;
        }
        $total = count($list);
//        dd($delivery_list->toArray());
        return datatable_response($list, $draw, $total);
    }
    // 【工单】【AI录音转文字】返回-列表-数据
    public function o1__order__item_ai_converted_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = DK_Common__Order__AI_Converted__Record::withTrashed()->select('*')
            ->with([
                'order_er'=>function($query) { $query->select(['*']); },
            ])
            ->where(['order_id'=>$id]);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);


        $total = $query->count();

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->get();

        foreach ($list as $k => $v)
        {
            if(!empty($v->result))
            {
                $result = json_decode($v->result);
                if(isset($result->choices[0]->message->content))
                {
                    $content = $result->choices[0]->message->content;
                    $content_decode = json_decode($content);
                    if(!$content_decode)
                    {
                        $content_fix = robustJsonFix($content);
                        $content_decode = json_decode($content_fix);
                        if(!$content_decode)
                        {
                            $content_fix_2 = robustJsonFixer($content_fix);
                            $content_decode = json_decode($content_fix_2);
                        }
                    }
                    $list[$k]->content = $content_decode;
                }
                else
                {
                    if(isset($result->error))
                    {
                        $list[$k]->content = $result->error;
                    }
                    else $list[$k]->content = null;
                }

                if(isset($result->usage))
                {
                    $list[$k]->usage = $result->usage;
                }
                else
                {
                    $list[$k]->usage = null;
                }
            }
            else
            {
                $list[$k]->content = null;
                $list[$k]->usage = null;
            }
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }
    // 【工单】【AI录音审核】返回-列表-数据
    public function o1__order__item_ai_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = DK_Common__Order__AI_Inspected__Record::withTrashed()->select('*')
            ->with([
                'order_er'=>function($query) { $query->select(['*']); },
            ])
            ->where(['order_id'=>$id]);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);


        $total = $query->count();

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->get();

        foreach ($list as $k => $v)
        {
            if(!empty($v->result))
            {
                $result = json_decode($v->result);
                if(isset($result->choices[0]->message->content))
                {
                    $content = $result->choices[0]->message->content;
                    $content_decode = json_decode($content);
                    if(!$content_decode)
                    {
                        $content_fix = robustJsonFix($content);
                        $content_decode = json_decode($content_fix);
                        if(!$content_decode)
                        {
                            $content_fix_2 = robustJsonFixer($content_fix);
                            $content_decode = json_decode($content_fix_2);
                        }
                    }
                    $list[$k]->content = $content_decode;
                }
                else
                {
                    if(isset($result->error))
                    {
                        $list[$k]->content = $result->error;
                    }
                    else $list[$k]->content = null;
                }

                if(isset($result->usage))
                {
                    $list[$k]->usage = $result->usage;
                }
                else
                {
                    $list[$k]->usage = null;
                }
            }
            else
            {
                $list[$k]->content = null;
                $list[$k]->usage = null;
            }
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }




    // 【工单】删除
    public function o1__order__item_delete($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-delete') return response_error([],"参数[operate]有误！");
        $item_id = $post_data["item_id"];
        if(intval($item_id) !== 0 && !$item_id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($item_id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");

        if($item->is_published != 0) return response_error([],"已发布，不能删除！");

        $this->get_me();
        $me = $this->me;

        // 判断操作权限
        if(!in_array($me->staff_category,[0,1,9,41])) return response_error([],"用户类型错误！");
//        if($me->user_type == 19 && ($item->item_active != 0 || $item->creator_id != $me->id)) return response_error([],"你没有操作权限！");
        if($me->staff_category == 41)
        {
            if($me->staff_position == 99)
            {
                if($item->creator_id != $me->id) return response_error([],"你没有操作权限！");
            }
//            else if($me->staff_position == 61)
//            {
//                if($item->creator_team_group_id != $me->team_group_id) return response_error([],"你没有操作权限！");
//            }
//            else if($me->staff_position == 41)
//            {
//                if($item->creator_team_id != $me->team_id) return response_error([],"你没有操作权限！");
//            }
            else if($me->staff_position == 31)
            {
                if($item->creator_department_id != $me->department_id) return response_error([],"你没有操作权限！");
                $todayStart = strtotime("today");
//                dd($item->created_at->timestamp);
                if($todayStart < $item->created_at->timestamp) return response_error([],"不能删除当天的工单！");
            }
            else
            {
                return response_error([],"用户类型错误！");
            }
        }

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $item->timestamps = false;
            $item_copy = $item;

            $item->timestamps = false;
//                $bool = $item->forceDelete();  // 永久删除
            $bool = $item->delete();  // 普通删除
            if(!$bool) throw new Exception("item--delete--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $item_id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 101;
                $record_data["operate_type"] = 1;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            DB::commit();
            $this->delete_the_item_files($item_copy);

            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }


    // 【工单】发布
    public function o1__order__item_publish($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $time = time();
        $date = date("Y-m-d");

        $operate = $post_data["operate"];
        if($operate != 'order--item-publish') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");

        if($item->is_published != 0)
        {
            return response_error([],"该【工单】已经发布过了，不要重复发布，刷新页面看下！");
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");
        if(in_array($me->user_type,[88]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $project_id = $item->project_id;
        $client_phone = $item->client_phone;

        $is_today_repeat = DK_Common__Order::where(['client_phone'=>$client_phone])
            ->where('id','<>',$id)
            ->where('is_published','=',1)
            ->where('published_date',$date)
            ->where('order_category',$item->order_category)
            ->count("*");
        if($is_today_repeat > 0)
        {
            return response_error([],"该号码今日已经提交过，不能重复提交！");
        }

        $is_repeat = DK_Common__Order::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
            ->where('id','<>',$id)
            ->where('is_published','=',1)
            ->where('order_category',$item->order_category)
            ->count("*");
        if($is_repeat == 0)
        {
            $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$client_phone])->count("*");
        }
        if($is_repeat > 0) $is_repeat += 1;

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($item->inspected_status == 1)
            {
                $item->inspected_status = 9;
            }


            // 二奢直接交付
            if($item->order_category == 99 && false)
            {
                $inspected_result = '通过';
                $delivered_result = '正常交付';

                // 审核
                $item->inspector_id = 0;
                $item->inspected_status = 1;
                $item->inspected_result = $inspected_result;
                $item->inspected_date = $date;
                $item->inspected_at = $time;


                $project = DK_Common__Project::find($item->project_id);
                if($project->client_id != 0)
                {
                    $delivered_client_id = $project->client_id;
                    $client = DK_Common__Client::find($delivered_client_id);
                    if(!$client) return response_error([],"客户不存在！");
                }
                else $delivered_client_id = 0;

                $delivered_project_id = $item->project_id;


                // 交付
                $item->is_distributive_condition = 0;
                $item->client_id = $delivered_client_id;
                $item->deliverer_id = 0;
                $item->delivered_status = 1;
                $item->delivered_result = $delivered_result;
                $item->delivered_at = $time;
                $item->delivered_date = $date;


                $pivot_delivery = new DK_Common__Delivery;
                if($client)
                {
                    $pivot_delivery_data["company_id"] = $client->company_id;
                    $pivot_delivery_data["channel_id"] = $client->channel_id;
                    $pivot_delivery_data["business_id"] = $client->business_id;
                }
                $pivot_delivery_data["order_category"] = $item->order_category;
                $pivot_delivery_data["delivery_type"] = 1;
                $pivot_delivery_data["project_id"] = $delivered_project_id;
                $pivot_delivery_data["client_id"] = $delivered_client_id;
                $pivot_delivery_data["original_project_id"] = $item->project_id;
                $pivot_delivery_data["order_id"] = $item->id;
                $pivot_delivery_data["client_type"] = $item->client_type;
                $pivot_delivery_data["client_phone"] = $item->client_phone;
                $pivot_delivery_data["delivered_result"] = '正常交付';
                $pivot_delivery_data["delivered_date"] = $date;
                $pivot_delivery_data["creator_id"] = $me->id;

                $bool_0 = $pivot_delivery->fill($pivot_delivery_data)->save();
                if(!$bool_0) throw new Exception("DK_Common__Delivery--insert--fail");

            }


            $item->is_repeat = $is_repeat;
            $item->is_published = 1;
            $item->published_at = $time;
            $item->published_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 11;
                $record_data["operate_type"] = 1;
                $record_data["process_category"] = 1;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            DB::commit();



            if(env('APP_ENV') == "production" && $item->order_category == 1)
            {
                if($item->api_is_pushed == 0)
                {
                    $push_data["item"] = "补牙";
                    $push_data["name"] = $item->client_name;
                    $push_data["phone"] = $item->client_phone;
                    $push_data["intention"] = $item->client_intention;
                    $push_data["city"] = $item->location_city;
                    $push_data["area"] = $item->location_district;
                    $push_data["toothcount"] = $item->teeth_count;
                    $push_data["addvx"] = (($item->is_wx) ? '是' : '否');
                    $push_data["vxaccount"] = (($item->wx_id) ? $item->wx_id : '');
                    $push_data["source"] = $item->channel_source;
                    $push_data["description"] = $item->description;

                    $request_result = $this->operate_api_push_order($push_data);

                    if($request_result['success'])
                    {
                        $result = json_decode($request_result['result']);
                        if($result->code == 0)
                        {
                            $item->api_is_pushed = 1;
                            $item->save();
                            return response_success([],"发布成功，推送成功!");
                        }
                        else
                        {
                            return response_error([],"发布成功，推送返回失败!");
                        }
                    }
                    else
                    {
                        return response_error([],"发布成功，接口推送失败!");
                    }
                }
            }


            return response_success([],"发布成功!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    public function o1__order__item_publish__v2($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $time = time();
        $date = date("Y-m-d");

        $operate = $post_data["operate"];
        if($operate != 'order--item-publish') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");

        if($item->created_type != 1)
        {
            return response_error([],"请先编辑该【工单】！");
        }

        if($item->is_published != 0)
        {
            return response_error([],"该【工单】已经发布过了，不要重复发布，刷新页面看下！");
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");
        if(in_array($me->user_type,[88]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $project_id = $item->project_id;
        $client_phone = $item->client_phone;


        // 电话号码必须为11位整数
        if(preg_match('/^1\d{10}$/', $client_phone) === 1)
        {
        }
        else return response_error([],"电话号码非法！");


        // 自动AI质检
        $ai_model = '';
        $inspecting_method = 0;
        $is_automatic_ai_converting = 0;
        $is_automatic_ai_inspecting = 0;
        $is_automatic_ai_inspecting_by_text = 0;

        $project = DK_Common__Project::find($item->project_id);
        if($project)
        {
            // 审核方式
            $inspecting_method = $project->inspecting_method;

            // 自动AI录音转文字
            if($project->is_automatic_ai_converting == 1)
            {
                $is_automatic_ai_converting = 1;
            }

            // 自动AI录音审核
            if($project->is_automatic_ai_inspecting == 1)
            {
                $is_automatic_ai_inspecting = 1;
                $ai_model = $project->ai_model;
            }

            // 自动AI文字审核
            if($project->is_automatic_ai_inspecting_by_text == 1)
            {
                $is_automatic_ai_inspecting_by_text = 1;
            }
        }
        else return response_error([],"工单所选【项目】不存在！");
//        dd($ai_model);
        // 判断项目与城市是否匹配
        if($project->location_city != $item->location_city)
        {
            return response_error([],"工单所选【城市】与项目所在【城市】不匹配！");
        }
        // 判断行政区与城市是否匹配
        $city = DK_Common__Location::where('location_city',$item->location_city)->first();
        if($city)
        {
            $location_district_list = explode("-", $city->location_district);
            if(!in_array($item->location_district,$location_district_list))
            {
                return response_error([],"工单所选【区域】不存在！");
            }
        }
        else return response_error([],"工单所选【城市】不存在！");


        $is_today_repeat = DK_Common__Order::where(['client_phone'=>$client_phone])
            ->where('id','<>',$id)
            ->where('is_published','=',1)
            ->where('published_date',$date)
            ->where('order_category',$item->order_category)
            ->count("*");
        if($is_today_repeat > 0)
        {
            return response_error([],"该号码今日已经提交过，不能重复提交！");
        }

        $is_repeat = DK_Common__Order::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
            ->where('id','<>',$id)
            ->where('is_published','=',1)
            ->where('order_category',$item->order_category)
            ->count("*");
        if($is_repeat == 0)
        {
            $is_repeat = DK_Common__Order__Import::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                ->where('order_category',$item->order_category)
                ->count("*");
            if($is_repeat == 0)
            {
                $is_repeat = DK_Common__Order__Import::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                    ->where('order_category',$item->order_category)
                    ->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$client_phone])->count("*");
                }
            }
        }
        if($is_repeat > 0) $is_repeat += 1;

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($item->inspected_status == 1)
            {
                $item->inspected_status = 9;
            }


            // 二奢直接交付
            if($item->order_category == 99 && false)
            {
                $inspected_result = '通过';
                $delivered_result = '正常交付';

                // 审核
                $item->inspector_id = 0;
                $item->inspected_status = 1;
                $item->inspected_result = $inspected_result;
                $item->inspected_date = $date;
                $item->inspected_at = $time;


                $project = DK_Common__Project::find($item->project_id);
                if($project->client_id != 0)
                {
                    $delivered_client_id = $project->client_id;
                    $client = DK_Common__Client::find($delivered_client_id);
                    if(!$client) return response_error([],"客户不存在！");
                }
                else $delivered_client_id = 0;

                $delivered_project_id = $item->project_id;


                // 交付
                $item->is_distributive_condition = 0;
                $item->client_id = $delivered_client_id;
                $item->deliverer_id = 0;
                $item->delivered_status = 1;
                $item->delivered_result = $delivered_result;
                $item->delivered_at = $time;
                $item->delivered_date = $date;


                $pivot_delivery = new DK_Common__Delivery;
                if($client)
                {
                    $pivot_delivery_data["company_id"] = $client->company_id;
                    $pivot_delivery_data["channel_id"] = $client->channel_id;
                    $pivot_delivery_data["business_id"] = $client->business_id;
                }
                $pivot_delivery_data["order_category"] = $item->order_category;
                $pivot_delivery_data["delivery_type"] = 1;
                $pivot_delivery_data["project_id"] = $delivered_project_id;
                $pivot_delivery_data["client_id"] = $delivered_client_id;
                $pivot_delivery_data["original_project_id"] = $item->project_id;
                $pivot_delivery_data["order_id"] = $item->id;
                $pivot_delivery_data["client_type"] = $item->client_type;
                $pivot_delivery_data["client_phone"] = $item->client_phone;
                $pivot_delivery_data["delivered_result"] = '正常交付';
                $pivot_delivery_data["delivered_date"] = $date;
                $pivot_delivery_data["creator_id"] = $me->id;

                $bool_0 = $pivot_delivery->fill($pivot_delivery_data)->save();
                if(!$bool_0) throw new Exception("DK_Common__Delivery--insert--fail");

            }


            // 自动AI录音转文字
            if($is_repeat == 0 && $is_automatic_ai_converting == 1)
            {
                $item->ai_converted_status = 1;
            }
            // 自动AI录音质检
            if($is_repeat == 0 && $is_automatic_ai_inspecting == 1)
            {
                $item->ai_inspected_status = 1;
            }
            $item->inspecting_method = $inspecting_method;
            $item->is_repeat = $is_repeat;
            $item->is_published = 1;
            $item->published_at = $time;
            $item->published_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 11;
                $record_data["operate_type"] = 1;
                $record_data["process_category"] = 1;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            // 自动AI录音转文字
            if($is_repeat == 0 && $is_automatic_ai_converting == 1)
            {
                $ai_converted = new DK_Common__Order__AI_Converted__Record;
                $ai_converted_data['item_status'] = 1;
                $ai_converted_data['order_id'] = $id;

                $bool_ai = $ai_converted->fill($ai_converted_data)->save();
                if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Converted__Record--insert--fail");
            }


            // 自动AI录音质检
            if($is_repeat == 0 && $is_automatic_ai_inspecting == 1)
            {
                $ai_inspected = new DK_Common__Order__AI_Inspected__Record;
                $ai_data['created_date'] = $date;
                $ai_data['item_status'] = 1;
                $ai_data['order_id'] = $id;

                $bool_ai = $ai_inspected->fill($ai_data)->save();
                if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Inspected__Record--insert--fail");
            }

            DB::commit();


            DK_Push_Oder_to_Vos_Data_Job::dispatch($id);


            //
            if($is_repeat == 0 && $is_automatic_ai_converting == 1)
            {
                DK_AI_Convert_Job::dispatch($ai_converted->id);
            }

            //
            if($is_repeat == 0 && $is_automatic_ai_inspecting == 1)
            {
                if($ai_model == 'qwen3.8-omni-flash')
                {
                    DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash::dispatch($ai_inspected->id);
                }
                else if($ai_model == 'qwen3.5-omni-plus')
                {
                    DK_AI_Inspect_Job::dispatch($ai_inspected->id);
                }
                else
                {
                    DK_AI_Inspect_Job::dispatch($ai_inspected->id);
                }
            }

            if(env('APP_ENV') == "production" && $item->order_category == 1)
            {
                if($item->api_is_pushed == 0)
                {
                    $push_data["item"] = "补牙";
                    $push_data["name"] = $item->client_name;
                    $push_data["phone"] = $item->client_phone;
                    $push_data["intention"] = $item->client_intention;
                    $push_data["city"] = $item->location_city;
                    $push_data["area"] = $item->location_district;
                    $push_data["toothcount"] = $item->teeth_count;
                    $push_data["addvx"] = (($item->is_wx) ? '是' : '否');
                    $push_data["vxaccount"] = (($item->wx_id) ? $item->wx_id : '');
                    $push_data["source"] = $item->channel_source;
                    $push_data["description"] = $item->description;

                    $request_result = $this->operate_api_push_order($push_data);

                    if($request_result['success'])
                    {
                        $result = json_decode($request_result['result']);
                        if($result->code == 0)
                        {
                            $item->api_is_pushed = 1;
                            $item->save();
                            return response_success([],"发布成功，推送成功!");
                        }
                        else
                        {
                            return response_error([],"发布成功，推送返回失败!");
                        }
                    }
                    else
                    {
                        return response_error([],"发布成功，接口推送失败!");
                    }
                }
            }

            return response_success([],"发布成功!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】推送
    public function o1__order__item__api_cpa_pushing($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $operate = $post_data["operate"];
        if($operate != 'order--item--api-cpa-pushing') return response_error([],"参数[operate]有误！");
        $channel = $post_data["channel"];
        if(!in_array($channel,[1,2])) return response_error([],"渠道有误！");

        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");


        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,71])) return response_error([],"你没有操作权限！");


        if($item->api_is_pushed_for_cpa == 0)
        {
            if($channel == 1)
            {
                $push_data["sourceCode"] = '2051126624782389248';
                $push_data["sourceName"] = '神书CPA';
            }
            else if($channel == 2)
            {
                $push_data["sourceCode"] = '1987785835776315392';
                $push_data["sourceName"] = '数智CPA';
            }


//            $push_data["oldID"] = '';
            $push_data["customerName"] = $item->client_name;
            $push_data["customerPhone"] = $item->client_phone;
            $push_data["clueDate"] = $datetime;
            $push_data["formContent"] = $item->description;
//            $push_data["remark"] = '';
            $push_data["cityName"] = $item->location_city;
            $push_data["areaName"] = $item->location_district;
//            dd($push_data);

            $push_data = json_encode($push_data);

            $url = "https://clue.gxtykq.com/clueMIANYANGAPI/api/receiveClues";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true); // post数据
            curl_setopt($ch, CURLOPT_POSTFIELDS, $push_data); // post的变量
            $result = curl_exec($ch);
            if(curl_errno($ch))
            {
                curl_close($ch);
                return response_error([],curl_error($ch));
            }
            else
            {
                curl_close($ch);
                $result = json_decode($result);
                if($result->code == 0)
                {
                    $item->api_is_pushed_for_cpa = $channel;
                    $item->save();
                    return response_success([],"推送成功！");
                }
                else return response_error([],$result->message);
            }

        }
        else return response_error([],'已经推送过了！');



    }
    // 【工单】推送
    public function o1__order__item__api_ty_pushing($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $operate = $post_data["operate"];
        if($operate != 'order--item--api-ty-pushing') return response_error([],"参数[operate]有误！");
        $channel = $post_data["channel"];
        if(!in_array($channel,[1,2])) return response_error([],"渠道有误！");

        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");


        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,71])) return response_error([],"你没有操作权限！");


        if($item->api_is_pushed_for_ty == 0)
        {
//            $push_data["oldID"] = '';
            $push_data["customerName"] = $item->client_name;
            $push_data["customerPhone"] = $item->client_phone;
            $push_data["clueDate"] = $datetime;
            $push_data["formContent"] = $item->description;
//            $push_data["remark"] = '';
            $push_data["cityName"] = $item->location_city;
            $push_data["areaName"] = $item->location_district;
//            dd($push_data);

            $push_data = json_encode($push_data);

            $url = "https://clue.gxtykq.com/clueMIANYANGAPI/api/receiveClues";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true); // post数据
            curl_setopt($ch, CURLOPT_POSTFIELDS, $push_data); // post的变量
            $result = curl_exec($ch);
            if(curl_errno($ch))
            {
                curl_close($ch);
                return response_error([],curl_error($ch));
            }
            else
            {
                curl_close($ch);
                $result = json_decode($result);
                if($result->code == 0)
                {
                    $item->api_is_pushed_for_cpa = $channel;
                    $item->save();
                    return response_success([],"推送成功！");
                }
                else return response_error([],$result->message);
            }

        }
        else return response_error([],'已经推送过了！');



    }

    // 【工单】修改
    public function o1__order__item_detail_editing_save($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-detail-editing') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $project_pre_id = $item->project_id;

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,41,51,61,71]))
        {
            return response_error([],"你没有操作权限！");
        }

        if($me->staff_category == 41 && $me->staff_position != 31 && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过修改时效，请联系部门总监！");
        }
        if(in_array($me->staff_category,[51,61]) && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过修改时效，请联系运营部！");
        }


        if($me->staff_category == 41 && in_array($me->staff_position,[41,51,61,71,99]))
        {
            // 客服团队不可编辑
            return response_error([],"客服团队不可编辑！");
        }
        else
        {
            $project_id = (int)$post_data["project_id"];
//            $client_phone = (int)$post_data["client_phone"];
            $client_phone = $item->client_phone;
        }

        $client_age = $post_data["client_age"];
        $client_name = trim($post_data["client_name"]);
        if($item->order_category == 1)
        {
            $client_type = $post_data["client_type"];
            $client_intention = $post_data["client_intention"];
        }
        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];
        $field_1 = $post_data["field_1"];
        $description = trim($post_data["description"]);


        // 电话号码必须为11位整数
        if(preg_match('/^1\d{10}$/', $item->client_phone) === 1)
        {
        }
        else return response_error([],"电话号码非法！");



        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');



        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["creator_company_id"] = $me->company_id;
        $record_data["creator_department_id"] = $me->department_id;
        $record_data["creator_team_id"] = $me->team_id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 2;


        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = '内容编辑';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '操作时间';
            $record_row['field'] = 'operation_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }

        if($me->staff_category == 41 && in_array($me->staff_position,[41,51,61,71,99]))
        {
            // 客服团队不可编辑
        }
        else
        {
            // 项目
            if($item->project_id != $project_id)
            {
                $item->load([
                    'project_er'=>function($query) { $query->select('id','name'); }
                ]);

                $project = DK_Common__Project::find($project_id);
                if($project)
                {
                    $record_row = [];
                    $record_row['title'] = '项目';
                    $record_row['field'] = 'project_id';
                    $record_row['before'] = $item->project_er->name.'('.$item->project_id.')';
                    $record_row['after'] = $project->name.'('.$project_id.')';
                    $record_content[] = $record_row;
                }
                else return response_error([],"选择的【项目】不存在，刷新页面重试！");
            }
        }

        // 客户年龄
        if($item->client_age != $client_age)
        {
            $record_row = [];
            $record_row['title'] = '年龄';
            $record_row['field'] = 'client_age';
            $record_row['before'] = $item->client_age;
            $record_row['after'] = $client_age;
            $record_content[] = $record_row;
        }
        // 客户姓名
        if($item->client_name != $client_name)
        {
            $record_row = [];
            $record_row['title'] = '姓名';
            $record_row['field'] = 'client_name';
            $record_row['before'] = $item->client_name;
            $record_row['after'] = $client_name;
            $record_content[] = $record_row;
        }

        // 客户电话
        if($me->staff_category == 41 && in_array($me->staff_position,[41,51,61,71,99]))
        {
            // 客服团队不可编辑
            return response_error([],"客服团队不可编辑！");
        }
        else
        {
            // 客户电话
            if($item->client_phone != $client_phone)
            {
                $record_row = [];
                $record_row['title'] = '电话';
                $record_row['field'] = 'client_phone';
                $record_row['before'] = $item->client_phone;
                $record_row['after'] = $client_phone;
                $record_content[] = $record_row;
            }
        }


        // 更改项目
        if($item->project_id != $project_id)
        {
            if($item->delivered_status > 0)
            {
                if(!in_array($me->staff_category,[0,1,71]))
                {
                    return response_error([],"工单已交付，请联系运营转单！");
                }
            }

//            $project_old = DK_Common__Project::find($item->project_id);
//            if(!$project_old) return response_error([],"工单所在项目不存在！");
            $project_new = DK_Common__Project::find($project_id);
            if(!$project_new) return response_error([],"所选项目不存在，请刷新重试！");
//            if($project_old->location_city != $project_new->location_city)
//            {
//                return response_error([],"所选项目必须与原项目在同一城市！");
//            }
            // 判断项目与城市是否匹配
            if($project_new->location_city != $location_city)
            {
                return response_error([],"工单所选【城市】与项目所在【城市】不匹配！");
            }
        }

        // 是否重复
        $is_repeat = 0;
        if($me->staff_category == 41 && in_array($me->staff_position,[41,51,61,71,99]))
        {
            // 客服团队不可编辑
            return response_error([],"客服团队不可编辑！");
        }
        else
        {
            // 是否重复
            if($item->project_id != $project_id || $item->client_phone != $client_phone)
            {
                $is_repeat = DK_Common__Order::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                    ->where('is_published','=',1)
                    ->where('order_category',$item->order_category)
                    ->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Common__Order__Import::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                        ->where('order_category',$item->order_category)
                        ->count("*");
                    if($is_repeat == 0)
                    {
                        $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$client_phone])->count("*");
                    }
                }
                if($is_repeat > 0) $is_repeat += 1;

                $record_row = [];
                $record_row['title'] = '是否重复';
                $record_row['field'] = 'is_repeat';
                $record_row['before'] = (($item->is_repeat) ? '是' : '否');
                $record_row['after'] = (($is_repeat) ? '是' : '否');
                $record_content[] = $record_row;
            }
        }
        if($is_repeat > 0) return response_error([],"该项目已经交付过了！");

        if($item->order_category == 1)
        {
            // 患者类型
            if($item->client_type != $client_type)
            {
                $record_row = [];
                $record_row['title'] = '患者类型';
                $record_row['field'] = 'client_type';
                $record_row['before'] = config('dk.common-config.dental_type.'.$item->client_type);
                $record_row['after'] = config('dk.common-config.dental_type.'.$client_type);
                $record_content[] = $record_row;
            }
            // 客户意愿
            if($item->client_intention != $client_intention)
            {
                $record_row = [];
                $record_row['title'] = '客户意愿';
                $record_row['field'] = 'client_intention';
                $record_row['before'] = $item->client_intention;
                $record_row['after'] = $client_intention;
                $record_content[] = $record_row;
            }
        }

        // 城市区域
        if($item->location_city != $location_city || $item->location_district != $location_district)
        {
            $record_row = [];
            $record_row['title'] = '城市区域';
            $record_row['field'] = 'location_city';
            $record_row['before'] = $item->location_city.'-'.$item->location_district;
            $record_row['after'] = $location_city.'-'.$location_district;
            $record_content[] = $record_row;
        }
//        // 城市
//        if($item->location_city != $location_city)
//        {
//            $record_row = [];
//            $record_row['title'] = '城市';
//            $record_row['field'] = 'location_city';
//            $record_row['before'] = $item->location_city;
//            $record_row['after'] = $location_city;
//            $record_content[] = $record_row;
//        }
//        // 区域
//        if($item->location_district != $location_district)
//        {
//            $record_row = [];
//            $record_row['title'] = '区域';
//            $record_row['field'] = 'location_district';
//            $record_row['before'] = $item->location_district;
//            $record_row['after'] = $location_district;
//            $record_content[] = $record_row;
//        }
        // 自定义1
        if($item->field_1 != $field_1)
        {
            $record_row = [];
            if($item->order_category == 1)
            {
                $record_row['title'] = '牙齿数量';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.teeth_count.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.teeth_count.'.$field_1);
            }
            else if($item->order_category == 11)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.aesthetic_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.aesthetic_type.'.$field_1);
            }
            else if($item->order_category == 31)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.luxury_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.luxury_type.'.$field_1);
            }
            $record_content[] = $record_row;
        }

        // 通话小结
        if($item->description != $description)
        {
            $record_row = [];
            $record_row['title'] = '通话小结';
            $record_row['field'] = 'project_id';
            $record_row['before'] = $item->description;
            $record_row['after'] = $description;
            $record_content[] = $record_row;
        }


        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($me->staff_category == 41 && in_array($me->staff_position,[41,51,61,71,99]))
            {
                // 客服团队不可编辑
            }
            else
            {
                if($item->project_id != $project_id || $item->client_phone != $client_phone)
                {
                    $item->is_repeat = $is_repeat;
                }
                if($item->project_id != $project_id) $item->project_id = $project_id;
                if($item->client_phone != $client_phone) $item->client_phone = $client_phone;
            }
            if($item->client_age != $client_age) $item->client_age = $client_age;
            if($item->client_name != $client_name) $item->client_name = $client_name;
            if($item->order_category == 1)
            {
                if($item->client_type != $client_type) $item->client_type = $client_type;
                if($item->client_intention != $client_intention) $item->client_intention = $client_intention;
            }
            if($item->location_city != $location_city) $item->location_city = $location_city;
            if($item->location_district != $location_district) $item->location_district = $location_district;
            if($item->field_1 != $field_1) $item->field_1 = $field_1;
            if($item->description != $description) $item->description = $description;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            // 是否重复
            if($project_pre_id != $project_id)
            {
                if($item->inspected_status != 1)
                {
                    $project_new = DK_Common__Project::find($project_id);
                    if($project_new && $project_new->is_automatic_ai_inspecting == 1)
                    {

                        $ai_inspected = new DK_Common__Order__AI_Inspected__Record;
                        $ai_data['created_date'] = $date;
                        $ai_data['item_status'] = 1;
                        $ai_data['order_id'] = $id;

                        $bool_ai = $ai_inspected->fill($ai_data)->save();
                        if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Inspected__Record--insert--fail");

                        $item->ai_inspected_status = 1;
                        $bool = $item->save();
                        if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                    }
                }
            }

            DB::commit();

            if(isset($project_new) && isset($ai_inspected))
            {
                if($project_new->ai_model == 'qwen3.8-omni-flash')
                {
                    DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash::dispatch($ai_inspected->id);
                }
                else if($project_new->ai_model == 'qwen3.5-omni-plus')
                {
                    DK_AI_Inspect_Job::dispatch($ai_inspected->id);
                }
                else
                {
                    DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash::dispatch($ai_inspected->id);
                }
            }

            return response_success([],"编辑成功!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }

    // 【工单】审核
    public function o1__order__item_inspecting_save($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-inspecting') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,51,61,71]))
        {
            return response_error([],"你没有操作权限！");
        }

        if(in_array($me->staff_category,[51,61]) && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过审核时效，请联系运营部！");
        }

        $inspected_result = $post_data["order-item-inspecting--inspected-result"];
        if(!in_array($inspected_result,config('dk.common-config.inspected_result_for_inspecting')))
        {
            return response_error([],"审核结果非法！");
        }
        $inspected_description = $post_data["order-item-inspecting--description"];
        $recording_quality = $post_data["order-item-inspecting--recording-quality"];


        if(in_array($inspected_result,['通过','折扣通过','郊区通过','内部通过']))
        {
            if(!isset($post_data["order--item-inspecting--key-info-hit"]))
            {
                return response_error([],"请选择命中关键信息！");
            }
            $key_info_hit = $post_data["order--item-inspecting--key-info-hit"];
            $key_info_hit_count = count($key_info_hit);
        }


        if(in_array($inspected_result,['拒绝','不合格','超区','超龄','虚假']))
        {
            if(!isset($post_data["order--item-inspecting--rejected-reason"]))
            {
                return response_error([],"请选择拒绝类型！");
            }
        }



        $project_id = $post_data["project_id"];
        $client_age = $post_data["client_age"];
        $client_name = $post_data["client_name"];
//        $client_phone = $post_data["client_phone"];
        $client_phone = $item->client_phone;
        if($item->order_category == 1)
        {
            $client_type = $post_data["client_type"];
            $client_intention = $post_data["client_intention"];
        }
        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];
        $field_1 = $post_data["field_1"];
        $description = trim($post_data["description"]);


        // 电话号码必须为11位整数
        if(preg_match('/^1\d{10}$/', $item->client_phone) === 1)
        {
        }
        else return response_error([],"电话号码非法！");

        if(in_array($inspected_result,['拒绝','不合格','虚假','超区','超龄']))
        {
            $item->inspected_result = '拒绝';
            $item->inspected_result_2 = '拒绝';
        }
        else if($inspected_result == '不合格')
        {
            $item->inspected_result = '拒绝';
            $item->inspected_result_2 = '不合格';
        }
        else if($inspected_result == '虚假')
        {
            $item->inspected_result = '拒绝';
            $item->inspected_result_2 = '虚假';
        }
        else if($inspected_result == '超区')
        {
            $item->inspected_result = '拒绝';
            $item->inspected_result_2 = '超区';
        }
        else if($inspected_result == '超龄')
        {
            $item->inspected_result = '拒绝';
            $item->inspected_result_2 = '超龄';
        }



        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


        $key_info_hit_text = '';
        $rejected_reason_text = '';


        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["creator_company_id"] = $me->company_id;
        $record_data["creator_department_id"] = $me->department_id;
        $record_data["creator_team_id"] = $me->team_id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 41;
        $record_data["operate_type"] = 51;
        $record_data["description"] = $inspected_description;


        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = '质检审核';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '审核时间';
            $record_row['field'] = 'inspected_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '审核结果';
            $record_row['field'] = 'inspected_result';
            $record_row['code'] = $inspected_result;

            $before__inspected_result = !empty($item->inspected_result) ? $item->inspected_result : '';
            if(in_array($before__inspected_result,['不合格','超区','超龄','虚假'])) $record_row['before'] = '拒绝.';
            else $record_row['before'] = $before__inspected_result;

            if(in_array($inspected_result,['不合格','超区','超龄','虚假'])) $record_row['after'] = '拒绝.';
            else $record_row['after'] = $inspected_result;

            $record_content[] = $record_row;


            if(in_array($inspected_result,['拒绝','不合格','超区','超龄','虚假']))
            {
                if(isset($post_data["order--item-inspecting--rejected-reason"]))
                {
                    $rejected_reason = $post_data["order--item-inspecting--rejected-reason"];

                    $record_row = [];
                    $record_row['title'] = '拒绝类型';
                    $record_row['field'] = 'handled_rejected_reason';
//                $record_row['code'] = $appealed_handled_result;

                    $record_row['before'] = '';
                    $reasons = '';
                    $char = '-';
                    foreach($rejected_reason as $v)
                    {
                        $rejected_reason_text .= $v.'-';
                        $reasons .= config('dk.common-config.rejected_reason.'.$v).'-';
                    }
                    $position_2 = strrpos($rejected_reason_text, $char);
                    if ($position_2 !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $rejected_reason_text = substr_replace($rejected_reason_text, '', $position_2, strlen($char));
                    }
                    $position = strrpos($reasons, $char);
                    if ($position !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $reasons = substr_replace($reasons, '', $position, strlen($char));
                    }
                    $record_row['after'] = $reasons;

                    $record_content[] = $record_row;
                }
            }

        }


        //
        if($inspected_result == '通过')
        {
            $record_row = [];
            $record_row['title'] = '通过档位';
            $record_row['field'] = '';
            $record_row['before'] = !empty($item->inspected_result_2) ? $item->inspected_result_2 : '';

            $item->inspected_result = '通过';
            if($key_info_hit_count >= 7)
            {
                $record_row['after'] = '一档';
            }
            else if($key_info_hit_count > 4 && $key_info_hit_count < 7)
            {
                $record_row['after'] = '二档';
            }
            else
            {
                $record_row['after'] = '三档';
            }
            $record_content[] = $record_row;
        }

        if(in_array($inspected_result,['通过','折扣通过','郊区通过','内部通过']))
        {
            $record_row = [];
            $record_row['title'] = '命中关键信息';
            $record_row['field'] = 'key_info_hit';
//                $record_row['code'] = $appealed_handled_result;

//            $record_row['before'] = !empty($item->key_info_hit) ? $item->key_info_hit : '';
            $record_row['before'] = '';

            $hits = '';
            $char = '-';
            foreach($key_info_hit as $v)
            {
                $key_info_hit_text .= $v.'-';
                $hits .= config('dk.common-config.key_info_hit.'.$v).'-';
            }
            $position_2 = strrpos($key_info_hit_text, $char);
            if ($position_2 !== false)
            {
                // 替换最后一个特定字符为空字符串
                $key_info_hit_text = substr_replace($key_info_hit_text, '', $position_2, strlen($char));
            }
            $position = strrpos($hits, $char);
            if ($position !== false)
            {
                // 替换最后一个特定字符为空字符串
                $hits = substr_replace($hits, '', $position, strlen($char));
            }
            $record_row['after'] = $hits;

            $record_content[] = $record_row;
        }

        if($inspected_description)
        {
            $record_row = [];
            $record_row['title'] = '审核说明';
            $record_row['field'] = 'inspected_description';
            $record_row['before'] = '';
            $record_row['after'] = $inspected_description;
            $record_content[] = $record_row;
        }

        // 项目
        if($item->project_id != $project_id)
        {
            $item->load([
                'project_er'=>function($query) { $query->select('id','name'); }
            ]);

            $project = DK_Common__Project::find($project_id);
            if($project)
            {
                $record_row = [];
                $record_row['title'] = '项目';
                $record_row['field'] = 'project_id';
                $record_row['before'] = $item->project_er->name.'('.$item->project_id.')';
                $record_row['after'] = $project->name.'('.$project_id.')';
                $record_content[] = $record_row;
            }
            else return response_error([],"选择的【项目】不存在，刷新页面重试！");
        }

        // 客户年龄
        if($item->client_age != $client_age)
        {
            $record_row = [];
            $record_row['title'] = '年龄';
            $record_row['field'] = 'client_age';
            $record_row['before'] = $item->client_age;
            $record_row['after'] = $client_age;
            $record_content[] = $record_row;
        }
        // 客户姓名
        if($item->client_name != $client_name)
        {
            $record_row = [];
            $record_row['title'] = '姓名';
            $record_row['field'] = 'client_name';
            $record_row['before'] = $item->client_name;
            $record_row['after'] = $client_name;
            $record_content[] = $record_row;
        }
        // 客户电话
        if($item->client_phone != $client_phone)
        {
            $record_row = [];
            $record_row['title'] = '电话';
            $record_row['field'] = 'client_phone';
            $record_row['before'] = $item->client_phone;
            $record_row['after'] = $client_phone;
            $record_content[] = $record_row;
        }


        // 更改项目
        if($item->project_id != $project_id)
        {
            if($item->delivered_status > 0)
            {
                if(!in_array($me->staff_category,[0,1,71]))
                {
                    return response_error([],"工单已交付，请联系运营转单！");
                }
            }

//            $project_old = DK_Common__Project::find($item->project_id);
//            if(!$project_old) return response_error([],"工单所在项目不存在！");
            $project_new = DK_Common__Project::find($project_id);
            if(!$project_new) return response_error([],"所选项目不存在，请刷新重试！");
//            if($project_new->location_city != $project_new->location_city)
//            {
//                return response_error([],"所选项目必须与原项目在同一城市！");
//            }
            // 判断项目与城市是否匹配
            if($project_new->location_city != $location_city)
            {
                return response_error([],"工单所选【城市】与项目所在【城市】不匹配！");
            }
        }
        // 是否重复
        $is_repeat = 0;
        if($item->project_id != $project_id || $item->client_phone != $client_phone)
        {
            $is_repeat = DK_Common__Order::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                ->where('is_published','=',1)
                ->where('order_category',$item->order_category)
                ->count("*");
            if($is_repeat == 0)
            {
                $is_repeat = DK_Common__Order__Import::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                    ->where('order_category',$item->order_category)
                    ->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$client_phone])->count("*");
                }
            }
            if($is_repeat > 0) $is_repeat += 1;

            $record_row = [];
            $record_row['title'] = '是否重复';
            $record_row['field'] = 'is_repeat';
            $record_row['before'] = (($item->is_repeat) ? '是' : '否');
            $record_row['after'] = (($is_repeat) ? '是' : '否');
            $record_content[] = $record_row;
        }
        if($is_repeat > 0) return response_error([],"该项目已经交付过了！");


        if($item->order_category == 1)
        {
            // 患者类型
            if($item->client_type != $client_type)
            {
                $record_row = [];
                $record_row['title'] = '患者类型';
                $record_row['field'] = 'client_type';
                $record_row['before'] = config('dk.common-config.dental_type.'.$item->client_type);
                $record_row['after'] = config('dk.common-config.dental_type.'.$client_type);
                $record_content[] = $record_row;
            }
            // 客户意愿
            if($item->client_intention != $client_intention)
        {
            $record_row = [];
            $record_row['title'] = '客户意愿';
            $record_row['field'] = 'client_intention';
            $record_row['before'] = $item->client_intention;
            $record_row['after'] = $client_intention;
            $record_content[] = $record_row;
        }
        }

        // 城市区域
        if($item->location_city != $location_city || $item->location_district != $location_district)
        {
            $record_row = [];
            $record_row['title'] = '城市区域';
            $record_row['field'] = 'location_city';
            $record_row['before'] = $item->location_city.'-'.$item->location_district;
            $record_row['after'] = $location_city.'-'.$location_district;
            $record_content[] = $record_row;
        }
//        // 城市
//        if($item->location_city != $location_city)
//        {
//            $record_row = [];
//            $record_row['title'] = '城市';
//            $record_row['field'] = 'location_city';
//            $record_row['before'] = $item->location_city;
//            $record_row['after'] = $location_city;
//            $record_content[] = $record_row;
//        }
//        // 区域
//        if($item->location_district != $location_district)
//        {
//            $record_row = [];
//            $record_row['title'] = '区域';
//            $record_row['field'] = 'location_district';
//            $record_row['before'] = $item->location_district;
//            $record_row['after'] = $location_district;
//            $record_content[] = $record_row;
//        }

        // 自定义1
        if($item->field_1 != $field_1)
        {
            $record_row = [];
            if($item->order_category == 1)
            {
                $record_row['title'] = '牙齿数量';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.teeth_count.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.teeth_count.'.$field_1);
            }
            else if($item->order_category == 11)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.aesthetic_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.aesthetic_type.'.$field_1);
            }
            else if($item->order_category == 31)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.luxury_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.luxury_type.'.$field_1);
            }
            $record_content[] = $record_row;
        }

        // 通话小结
        if($item->description != $description)
        {
            $record_row = [];
            $record_row['title'] = '通话小结';
            $record_row['field'] = 'project_id';
            $record_row['before'] = $item->description;
            $record_row['after'] = $description;
            $record_content[] = $record_row;
        }


        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($item->project_id != $project_id || $item->client_phone != $client_phone)
            {
                $item->is_repeat = $is_repeat;
            }
            if($item->project_id != $project_id) $item->project_id = $project_id;
            if($item->client_age != $client_age) $item->client_name = $client_age;
            if($item->client_name != $client_name) $item->client_name = $client_name;
            if($item->client_phone != $client_phone) $item->client_phone = $client_phone;
            if($item->order_category == 1)
            {
                if($item->client_type != $client_type) $item->client_type = $client_type;
                if($item->client_intention != $client_intention) $item->client_intention = $client_intention;
            }
            if($item->location_city != $location_city) $item->location_city = $location_city;
            if($item->location_district != $location_district) $item->location_district = $location_district;
            if($item->field_1 != $field_1) $item->field_1 = $field_1;
            if($item->description != $description) $item->description = $description;

            $item->inspector_id = $me->id;
            $item->inspected_status = 1;
            if($inspected_result == '通过')
            {
                $item->inspected_result = '通过';
                if($key_info_hit_count >= 7)
                {
                    $item->inspected_result_2 = '一档';
                    $item->manual_inspected_result = '通过·一档';
                }
                else if($key_info_hit_count > 4 && $key_info_hit_count < 7)
                {
                    $item->inspected_result_2 = '二档';
                    $item->manual_inspected_result = '通过·二档';
                }
                else
                {
                    $item->inspected_result_2 = '三档';
                    $item->manual_inspected_result = '通过·三档';
                }
            }
            else if($inspected_result == '通过·一档')
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '一档';
                $item->manual_inspected_result = '通过·一档';
            }
            else if($inspected_result == '通过·二档')
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '二档';
                $item->manual_inspected_result = '通过·二档';
            }
            else if($inspected_result == '通过·三档')
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '三档';
                $item->manual_inspected_result = '通过·三档';
            }
            else if($inspected_result == '拒绝')
            {
                $item->inspected_result = '拒绝';
                $item->inspected_result_2 = '拒绝';
                $item->manual_inspected_result = '拒绝·拒绝';
            }
            else if($inspected_result == '不合格')
            {
                $item->inspected_result = '拒绝';
                $item->inspected_result_2 = '不合格';
                $item->manual_inspected_result = '拒绝·不合格';
            }
            else if($inspected_result == '虚假')
            {
                $item->inspected_result = '拒绝';
                $item->inspected_result_2 = '虚假';
                $item->manual_inspected_result = '拒绝·虚假';
            }
            else if($inspected_result == '超区')
            {
                $item->inspected_result = '拒绝';
                $item->inspected_result_2 = '超区';
                $item->manual_inspected_result = '拒绝·超区';
            }
            else if($inspected_result == '超龄')
            {
                $item->inspected_result = '拒绝';
                $item->inspected_result_2 = '超龄';
                $item->manual_inspected_result = '拒绝·超龄';
            }
            else
            {
                $item->inspected_result = $inspected_result;
                $item->inspected_result_2 = '';
                $item->manual_inspected_result = $inspected_result;
            }
//            if($inspected_description)
//            {
//                $item->inspected_description = $inspected_description;
//            }

            if($key_info_hit_text) $item->key_info_hit = $key_info_hit_text;
            if($rejected_reason_text) $item->rejected_reason = $rejected_reason_text;

            $item->recording_quality = $recording_quality;
            $item->inspected_at = $time;
            $item->inspected_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            DB::commit();


            return response_success([],"审核完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }

    // 【工单】申诉·申请
    public function o1__order__item_appealing_save($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-appealing') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,41]))
        {
            return response_error([],"你没有操作权限！");
        }

        if($me->staff_category == 41 && $me->staff_position != 31 && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过申诉时效，请联系部门总监！");
        }

        $appealed_url = $post_data["order--item-appealing--url"];
        $appealed_description = $post_data["order--item-appealing--description"];



        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');



        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["creator_company_id"] = $me->company_id;
        $record_data["creator_department_id"] = $me->department_id;
        $record_data["creator_team_id"] = $me->team_id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 41;
        $record_data["operate_type"] = 61;
        $record_data["description"] = $appealed_description;


        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = '工单申诉';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '申诉时间';
            $record_row['field'] = 'handled_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }
        if($appealed_url)
        {
            $record_row = [];
            $record_row['title'] = '录音url';
            $record_row['field'] = 'handled_url';
            $record_row['code'] = $appealed_url;

            $record_row['before'] = '';
            $record_row['after'] = $appealed_url;

            $record_content[] = $record_row;
        }
        if($appealed_description)
        {
            $record_row = [];
            $record_row['title'] = '申诉说明';
            $record_row['field'] = 'handled_description';
            $record_row['before'] = '';
            $record_row['after'] = $appealed_description;
            $record_content[] = $record_row;
        }
        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
//            $item->appellant_id = $me->id;
            $item->appealed_status = 1;
            if($appealed_url) $item->appealed_url = $appealed_url;
//            if($appealed_description) $item->appealed_description = $appealed_description;
//            $item->appealed_at = time();
            $item->appealed_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            DB::commit();

            return response_success([],"申诉完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }

    // 【工单】申诉·确认
    public function o1__order__item_appealed_confirming_save($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-appealed-confirming') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,41]))
        {
            return response_error([],"你没有操作权限！");
        }
        if(!in_array($me->staff_position,[0,1,31,41,61]))
        {
            return response_error([],"你没有操作权限！");
        }

        if($me->staff_category == 41 && $me->staff_position != 31 && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过申诉时效，请联系部门总监！");
        }

        $confirming_url = $post_data["order--item-appealed-confirming--url"];
        $confirming_result = $post_data["order--item-appealed-confirming--result"];
        $confirming_description = $post_data["order--item-appealed-confirming--description"];


        if(!in_array($confirming_result,[1,2]))
        {
            return response_error([],"申诉确认结果有误！");
        }

        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $rejected_reason_text = '';



        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["creator_company_id"] = $me->company_id;
        $record_data["creator_department_id"] = $me->department_id;
        $record_data["creator_team_id"] = $me->team_id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 41;
        $record_data["operate_type"] = 61;
        $record_data["description"] = $confirming_description;


        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = '申诉确认';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '确认时间';
            $record_row['field'] = 'confirming_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '确认结果';
            $record_row['field'] = 'confirming_time';
            $record_row['before'] = '';
            if($confirming_result == 1)
            {
                $record_row['after'] = '申诉·确认';
            }
            else if($confirming_result == 2)
            {
                $record_row['after'] = '申诉·驳回';
            }
            else $record_row['after'] = '';
            $record_content[] = $record_row;

            if($confirming_result == 2)
            {
                $record_row['after'] = '申诉·驳回';

                if(isset($post_data["order--item-appealed-confirming--rejected-reason"]))
                {
                    $rejected_reason = $post_data["order--item-appealed-confirming--rejected-reason"];

                    $record_row = [];
                    $record_row['title'] = '拒绝类型';
                    $record_row['field'] = 'confirming_rejected_reason';
//                $record_row['code'] = $appealed_handled_result;

                    $record_row['before'] = '';
                    $reasons = '';
                    $char = '-';
                    foreach($rejected_reason as $v)
                    {
                        $rejected_reason_text .= $v.'-';
                        $reasons .= config('dk.common-config.rejected_reason.'.$v).'-';
                    }
                    $position_2 = strrpos($rejected_reason_text, $char);
                    if ($position_2 !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $rejected_reason_text = substr_replace($rejected_reason_text, '', $position_2, strlen($char));
                    }
                    $position = strrpos($reasons, $char);
                    if ($position !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $reasons = substr_replace($reasons, '', $position, strlen($char));
                    }
                    $record_row['after'] = $reasons;

                    $record_content[] = $record_row;
                }
            }
        }
//        if($confirming_url)
//        {
//            $record_row = [];
//            $record_row['title'] = '录音url';
//            $record_row['field'] = 'handled_url';
//            $record_row['code'] = $appealed_url;
//
//            $record_row['before'] = '';
//            $record_row['after'] = $appealed_url;
//
//            $record_content[] = $record_row;
//        }
        if($confirming_description)
        {
            $record_row = [];
            $record_row['title'] = '确认说明';
            $record_row['field'] = 'confirming_description';
            $record_row['before'] = '';
            $record_row['after'] = $confirming_description;
            $record_content[] = $record_row;
        }
        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $item->appellant_id = $me->id;
            if($confirming_result == 1) $item->appealed_status = 2;
            else if($confirming_result == 2) $item->appealed_status = 7;

//            if($appealed_url) $item->appealed_url = $appealed_url;
//            if($appealed_description) $item->appealed_description = $appealed_description;
//            $item->appealed_at = time();
            $item->appealed_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            DB::commit();

            return response_success([],"申诉完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }

    // 【工单】申诉·处理
    public function o1__order__item_appealed_handling_save($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-appealed-handling') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,51,61,71]))
        {
            return response_error([],"你没有操作权限！");
        }

        if(in_array($me->staff_category,[51,61]) && $item->published_at < strtotime("yesterday"))
        {
            return response_error([],"超过处理时效，请联系运营部！");
        }

        $appealed_handled_result = $post_data["order--item-appealed-handling--result"];
        if(!array_key_exists($appealed_handled_result,config('dk.common-config.appealed_handled_result')))
        {
            return response_error([],"处理结果非法！");
        }
        $appealed_handled_description = $post_data["order--item-appealed-handling--description"];

        $project_id = $post_data["project_id"];
        $client_name = $post_data["client_name"];
//        $client_phone = $post_data["client_phone"];
        $client_phone = $item->client_phone;
        if($item->order_category == 1)
        {
            $client_type = $post_data["client_type"];
            $client_intention = $post_data["client_intention"];
        }
        $location_city = $post_data["location_city"];
        $location_district = $post_data["location_district"];
        $field_1 = $post_data["field_1"];
        $description = trim($post_data["description"]);


        // 电话号码必须为11位整数
        if(preg_match('/^1\d{10}$/', $item->client_phone) === 1)
        {
        }
        else return response_error([],"电话号码非法！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $rejected_reason_text = '';


        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["creator_company_id"] = $me->company_id;
        $record_data["creator_department_id"] = $me->department_id;
        $record_data["creator_team_id"] = $me->team_id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 41;
        $record_data["operate_type"] = 69;
        $record_data["description"] = $appealed_handled_description;


        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = '复核处理';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '审核时间';
            $record_row['field'] = 'handled_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '复核结果';
            $record_row['field'] = 'handled_result';
            $record_row['code'] = $appealed_handled_result;

            $record_row['before'] = '';
//            if($appealed_handled_result == 1) $record_row['after'] = '申诉·成功';
//            else if($appealed_handled_result == 9) $record_row['after'] = '申诉·失败';
            if(array_key_exists($appealed_handled_result,config('dk.common-config.appealed_handled_result')))
            {
                $record_row['after'] = config('dk.common-config.appealed_handled_result.'.$appealed_handled_result);
            }
            else $record_row['after'] = '复核结果有误！';

            $record_content[] = $record_row;

            if($appealed_handled_result == 9)
            {
                if(isset($post_data["order--item-appealed-handling--rejected-reason"]))
                {
                    $rejected_reason = $post_data["order--item-appealed-handling--rejected-reason"];

                    $record_row = [];
                    $record_row['title'] = '拒绝类型';
                    $record_row['field'] = 'handled_rejected_reason';
//                $record_row['code'] = $appealed_handled_result;

                    $record_row['before'] = '';
                    $reasons = '';
                    $char = '-';
                    foreach($rejected_reason as $v)
                    {
                        $rejected_reason_text .= $v.'-';
                        $reasons .= config('dk.common-config.rejected_reason.'.$v).'-';
                    }
                    $position_2 = strrpos($rejected_reason_text, $char);
                    if ($position_2 !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $rejected_reason_text = substr_replace($rejected_reason_text, '', $position_2, strlen($char));
                    }
                    $position = strrpos($reasons, $char);
                    if ($position !== false)
                    {
                        // 替换最后一个特定字符为空字符串
                        $reasons = substr_replace($reasons, '', $position, strlen($char));
                    }
                    $record_row['after'] = $reasons;

                    $record_content[] = $record_row;
                }
            }
        }
        if($appealed_handled_description)
        {
            $record_row = [];
            $record_row['title'] = '复核说明';
            $record_row['field'] = 'handled_description';
            $record_row['before'] = '';
            $record_row['after'] = $appealed_handled_description;
            $record_content[] = $record_row;
        }

        // 项目
        if($item->project_id != $project_id)
        {
            $item->load([
                'project_er'=>function($query) { $query->select('id','name'); }
            ]);

            $project = DK_Common__Project::find($project_id);
            if($project)
            {
                $record_row = [];
                $record_row['title'] = '项目修改';
                $record_row['field'] = 'project_id';
                $record_row['before'] = $item->project_er->name.'('.$item->project_id.')';
                $record_row['after'] = $project->name.'('.$project_id.')';
                $record_content[] = $record_row;
            }
            else return response_error([],"选择的【项目】不存在，刷新页面重试！");
        }
        // 客户姓名
        if($item->client_name != $client_name)
        {
            $record_row = [];
            $record_row['title'] = '客户姓名';
            $record_row['field'] = 'client_name';
            $record_row['before'] = $item->client_name;
            $record_row['after'] = $client_name;
            $record_content[] = $record_row;
        }
        // 客户电话
        if($item->client_phone != $client_phone)
        {
            $record_row = [];
            $record_row['title'] = '电话';
            $record_row['field'] = 'client_phone';
            $record_row['before'] = $item->client_phone;
            $record_row['after'] = $client_phone;
            $record_content[] = $record_row;
        }

        // 是否重复
        if($item->project_id != $project_id || $item->client_phone != $client_phone)
        {
            $is_repeat = DK_Common__Order::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                ->where('is_published','=',1)
                ->where('order_category',$item->order_category)
                ->count("*");
            if($is_repeat == 0)
            {
                $is_repeat = DK_Common__Order__Import::where(['delivered_project_id'=>$project_id,'client_phone'=>$client_phone])
                    ->where('order_category',$item->order_category)
                    ->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$client_phone])->count("*");
                }
            }
            if($is_repeat > 0) $is_repeat += 1;

            $record_row = [];
            $record_row['title'] = '是否重复';
            $record_row['field'] = 'is_repeat';
            $record_row['before'] = (($item->is_repeat) ? '是' : '否');
            $record_row['after'] = (($is_repeat) ? '是' : '否');
            $record_content[] = $record_row;
        }

        if($item->order_category == 1)
        {
            // 患者类型
            if($item->client_type != $client_type)
            {
                $record_row = [];
                $record_row['title'] = '患者类型';
                $record_row['field'] = 'client_type';
                $record_row['before'] = config('dk.common-config.dental_type.'.$item->client_type);
                $record_row['after'] = config('dk.common-config.dental_type.'.$client_type);
                $record_content[] = $record_row;
            }
            // 客户意愿
            if($item->client_intention != $client_intention)
            {
                $record_row = [];
                $record_row['title'] = '客户意愿';
                $record_row['field'] = 'client_intention';
                $record_row['before'] = $item->client_intention;
                $record_row['after'] = $client_intention;
                $record_content[] = $record_row;
            }
        }

        // 城市区域
        if($item->location_city != $location_city || $item->location_district != $location_district)
        {
            $record_row = [];
            $record_row['title'] = '城市区域';
            $record_row['field'] = 'location_city';
            $record_row['before'] = $item->location_city.'-'.$item->location_district;
            $record_row['after'] = $location_city.'-'.$location_district;
            $record_content[] = $record_row;
        }
//        // 城市
//        if($item->location_city != $location_city)
//        {
//            $record_row = [];
//            $record_row['title'] = '城市';
//            $record_row['field'] = 'location_city';
//            $record_row['before'] = $item->location_city;
//            $record_row['after'] = $location_city;
//            $record_content[] = $record_row;
//        }
//        // 区域
//        if($item->location_district != $location_district)
//        {
//            $record_row = [];
//            $record_row['title'] = '区域';
//            $record_row['field'] = 'location_district';
//            $record_row['before'] = $item->location_district;
//            $record_row['after'] = $location_district;
//            $record_content[] = $record_row;
//        }
        // 自定义1

        // 自定义1
        if($item->field_1 != $field_1)
        {
            $record_row = [];
            if($item->order_category == 1)
            {
                $record_row['title'] = '牙齿数量';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.teeth_count.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.teeth_count.'.$field_1);
            }
            else if($item->order_category == 11)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.aesthetic_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.aesthetic_type.'.$field_1);
            }
            else if($item->order_category == 31)
            {
                $record_row['title'] = '品类';
                $record_row['field'] = 'field_1';
                $record_row['before'] = config('dk.common-config.luxury_type.'.$item->field_1);
                $record_row['after'] = config('dk.common-config.luxury_type.'.$field_1);
            }
            $record_content[] = $record_row;
        }

        // 通话小结
        if($item->description != $description)
        {
            $record_row = [];
            $record_row['title'] = '通话小结';
            $record_row['field'] = 'project_id';
            $record_row['before'] = $item->description;
            $record_row['after'] = $description;
            $record_content[] = $record_row;
        }


        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($item->project_id != $project_id || $item->client_phone != $client_phone)
            {
                $item->is_repeat = $is_repeat;
            }
            if($item->project_id != $project_id) $item->project_id = $project_id;
            if($item->client_name != $client_name) $item->client_name = $client_name;
            if($item->client_phone != $client_phone) $item->client_phone = $client_phone;
            if($item->order_category == 1)
            {
                if($item->client_type != $client_type) $item->client_type = $client_type;
                if($item->client_intention != $client_intention) $item->client_intention = $client_intention;
            }
            if($item->location_city != $location_city) $item->location_city = $location_city;
            if($item->location_district != $location_district) $item->location_district = $location_district;
            if($item->field_1 != $field_1) $item->field_1 = $field_1;
            if($item->description != $description) $item->description = $description;

            if($appealed_handled_result == 1)
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 2)
            {
                $item->inspected_result = '折扣通过';
                $item->inspected_result_2 = '';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 3)
            {
                $item->inspected_result = '郊区通过';
                $item->inspected_result_2 = '';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 4)
            {
                $item->inspected_result = '内部通过';
                $item->inspected_result_2 = '';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 5)
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '一档';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 6)
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '二档';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 7)
            {
                $item->inspected_result = '通过';
                $item->inspected_result_2 = '三档';
                $item->appealed_status = 11;
            }
            else if($appealed_handled_result == 9)
            {
//                $item->inspected_result = '拒绝';
//                $item->inspected_result_2 = '拒绝';
                $item->appealed_status = 19;
            }
            else
            {

            }
            $item->appealed_handler_id = $me->id;
//            $item->appealed_status = 9;
            $item->appealed_result = $appealed_handled_result;
//            if($appealed_handled_description) $item->appealed_handled_description = $appealed_handled_description;
//            $item->appealed_at = time();
            $item->appealed_handled_date = $date;

            if($rejected_reason_text) $item->rejected_reason = $rejected_reason_text;

            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            DB::commit();

            return response_success([],"申诉·处理完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }

    // 【工单】申诉
    public function v1_operate_for_order_item_appeal($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-appeal') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");
        if(in_array($me->user_type,[88]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

//        $inspected_result = $post_data["inspected_result"];
//        if(!in_array($inspected_result,config('info.inspected_result'))) return response_error([],"审核结果非法！");
        $appealed_url = $post_data["appealed_url"];
        $appealed_description = $post_data["appealed_description"];


        $before = $item->inspected_result;

        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $item->appellant_id = $me->id;
            $item->appealed_status = 1;
            if($appealed_url) $item->appealed_url = $appealed_url;
            if($appealed_description) $item->appealed_description = $appealed_description;
//            $item->appealed_at = time();
            $item->appealed_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 21;
                $record_data["record_category"] = 11;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 71;
                $record_data["operate_category"] = 93;
                $record_data["operate_type"] = 1;
                $record_data["process_category"] = 1;
                $record_data["description"] = $appealed_description;

                $record_content = [];

                $record_row['field'] = 'appeal_description';
                $record_row['title'] = '说明';
                $record_row['before'] = '';
                $record_row['after'] = $appealed_description;
                $record_content[] = $record_row;

                if($appealed_url)
                {
                    $record_row['field'] = 'appealed_url';
                    $record_row['title'] = '录音';
                    $record_row['before'] = '';
                    $record_row['after'] = $appealed_url;
                    $record_content[] = $record_row;
                }

                $record_row['field'] = 'appeal_time';
                $record_row['title'] = '时间';
                $record_row['before'] = '';
                $record_row['after'] = $datetime;
                $record_content[] = $record_row;

                $record_data["content"] = json_encode($record_content);

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            DB::commit();

            return response_success([],"申诉提交完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }

    // 【工单】申诉-处理
    public function v1_operate_for_order_item_appeal_handle($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-appeal-handle') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,91])) return response_error([],"你没有操作权限！");
//        if(in_array($me->user_type,[71,87]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $appealed_handled_result = $post_data["appealed_handled_result"];
        if(!array_key_exists($appealed_handled_result,config('info.appealed_handled_result'))) return response_error([],"申诉结果非法！");
        $appealed_handled_description = $post_data["appealed_handled_description"];


        $before = $item->appealed_handled_result;

        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($appealed_handled_result == 1)
            {
                $item->inspected_result = '通过';
            }
            $item->appealed_handler_id = $me->id;
            $item->appealed_status = 9;
            $item->appealed_result = $appealed_handled_result;
            if($appealed_handled_description) $item->appealed_handled_description = $appealed_handled_description;
//            $item->appealed_at = time();
            $item->appealed_handled_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 21;
                $record_data["record_category"] = 11;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 71;
                $record_data["operate_category"] = 94;
                $record_data["operate_type"] = 1;
                $record_data["process_category"] = 1;
                $record_data["description"] = $appealed_handled_description;

                $record_content = [];

                if($appealed_handled_result == 1) $result_txt = config('info.appealed_handled_result')[$appealed_handled_result];
                else if($appealed_handled_result == 9) $result_txt = config('info.appealed_handled_result')[$appealed_handled_result];
                else $result_txt = '结果有误';
                $record_row['title'] = '结果';
                $record_row['field'] = 'appealed_handled_result';
                $record_row['code'] = $appealed_handled_result;
                $record_row['before'] = '';
                $record_row['after'] = $result_txt;
                $record_content[] = $record_row;

                $record_row['field'] = 'appealed_handled_description';
                $record_row['title'] = '说明';
                $record_row['before'] = '';
                $record_row['after'] = $appealed_handled_description;
                $record_content[] = $record_row;

                $record_row['field'] = 'appeal_handle_time';
                $record_row['title'] = '时间';
                $record_row['before'] = '';
                $record_row['after'] = $datetime;
                $record_content[] = $record_row;

                $record_data["content"] = json_encode($record_content);

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }


            DB::commit();

            return response_success([],"申诉处理完成!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }

    // 【工单】交付
    public function o1__order__item_delivering_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-delivering') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
        $client_phone = $item->client_phone;
        $order_category = $item->order_category;

        $this->get_me();
        $me = $this->me;

        // [判断]操作权限
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");
//        if(in_array($me->staff_position,[99]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $is_next = 0;
        $is_delivery = 0;
        $delivered_result = '';
        $non_delivery_reason = '';


        $delivered_result = $post_data["order-item-delivering--delivered-result"];
        if(!in_array($delivered_result,config('dk.common-config.delivered_result'))) return response_error([],"交付结果参数有误！");


        // [判断]交付结果
        if(in_array($delivered_result,['正常交付','折扣交付','郊区交付','内部交付']))
        {
            // 立即交付
            $is_next = 1;
            $is_delivery = 1;
        }
        else if(in_array($delivered_result,['隔日交付']))
        {
            // 隔日交付
            $is_next = 0;
            $is_delivery = 9;
        }
        else
        {
            // 不交付
            $is_next = 0;
            $is_delivery = 91;
        }


        // [获取]参数
        $project_id = !empty($post_data["project_id"]) ? (int)$post_data["project_id"] : 0;
        $client_id = !empty($post_data["client_id"]) ? (int)$post_data["client_id"] : 0;
        $delivered_description = $post_data["order-item-delivering--description"];
//        $recording_address = $post_data["order-item-delivering--recording-address"];
//        $is_distributive_condition = $post_data["is_distributive_condition"];


        // [设置]交付项目&客户id
        $delivered_project_id = 0;
        $delivered_client_id = 0;


        if($project_id > 0)
        {
            $delivered_project_id = $project_id;
        }
        else
        {
            $delivered_project_id = $item->project_id;
        }


        // [判断]【项目】是否存在
        if($is_next == 1)
        {
            if($delivered_project_id > 0)
            {
                $project = DK_Common__Project::find($delivered_project_id);
                if(!$project)
                {
//            return response_error([],"交付【项目】不存在！");
                    $is_next = 0;
                    $is_delivery = 99;
                    $delivered_result = '交付失败';
                    $non_delivery_reason = '项目不存在！';
                }

                if($client_id > 0)
                {
                    $delivered_client_id = $client_id;
                }
                else
                {
                    $delivered_client_id == $project->client_id;
                }
            }
            else
            {
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '交付【项目】不存在！';
            }
        }


        // [判断]【客户】是否存在
        if($is_next == 1)
        {
            if($delivered_client_id > 0)
            {
                $client = DK_Common__Client::find($delivered_client_id);
                if(!$client)
                {
//                return response_error([],"交付【客户】不存在！");
                    $is_next = 0;
                    $is_delivery = 99;
                    $delivered_result = '交付失败';
                    $non_delivery_reason = '客户不存在！';
                }
            }
            else
            {
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '交付【客户】不存在！';
            }
        }


        // [判断]【工单】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('delivered_project_id',$delivered_project_id)->orWhere('delivered_client_id',$delivered_client_id);
                })
                ->where('id','<>',$id)
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $delivered_project_id)
                    {
//                        $delivered_result = '项目·重复';
                        $delivered_result = '重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $delivered_client_id)
                    {
//                        $delivered_result = '客户·重复';
                        $delivered_result = '重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【导入】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('delivered_project_id',$delivered_project_id)->orWhere('delivered_client_id',$delivered_client_id);
                })
                ->where('id','<>',$id)
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $delivered_project_id)
                    {
//                        $delivered_result = '项目·重复';
                        $delivered_result = '重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $delivered_client_id)
                    {
//                        $delivered_result = '客户·重复';
                        $delivered_result = '重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【交付】是否重复
        if($is_next == 1)
        {
            $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('project_id',$delivered_project_id)->orWhere('client_id',$delivered_client_id);
                })
                ->where('id','<>',$item->delivery_id)
                ->get();
            if(count($is_delivered_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_delivered_list as $d)
                {
                    // 判断项目
                    if($d->project_id == $delivered_project_id)
                    {
                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【交付项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($d->client_id == $delivered_client_id)
                    {
                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【交付客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }




        $before = $item->delivered_result;
        $before = !empty($before) ? $before : '';


        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 71;
        $record_data["operate_type"] = 1;
        $record_data["column_name"] = "delivered_result";

        $record_content = [];

        if(true)
        {
            $record_row = [];
            $record_row['title'] = '操作';
            $record_row['field'] = 'item_delivering';
            $record_row['before'] = '';
            $record_row['after'] = '正常交付';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '时间';
            $record_row['field'] = 'delivered_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '项目';
            $record_row['field'] = 'project_id';
            $record_row['before'] = '';
            if($project)
            {
                $record_row['value'] = $project_id;
                $record_row['after'] = $project->name.'('.$project_id.')';
            }
            else
            {
                $record_row['after'] = $item->project_id;
            }
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '客户';
            $record_row['field'] = 'client_id';
            $record_row['before'] = '';
            if($client)
            {
                $record_row['value'] = $client_id;
                $record_row['after'] = $client->name.'('.$client_id.')';
            }
            else
            {
                $record_row['after'] = $item->client_id;
            }
            $record_content[] = $record_row;
        }


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '结果';
            $record_row['field'] = 'delivered_result';
            $record_row['code'] = '';
            $record_row['before'] = $before;
            $record_row['after'] = $delivered_result;
            $record_content[] = $record_row;
        }

        if($non_delivery_reason)
        {
            $record_row = [];
            $record_row['title'] = '说明';
            $record_row['field'] = 'delivered_description';
            $record_row['before'] = '';
            $record_row['after'] = $non_delivery_reason;
            $record_content[] = $record_row;
        }

        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($is_delivery > 0)
            {
                if($is_delivery == 1)
                {
                    $delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$item->id])->first();
                    if($delivery)
                    {
                        if($client)
                        {
                            $delivery->company_id = $client->company_id;
                            $delivery->channel_id = $client->channel_id;
                            $delivery->business_id = $client->business_id;
                        }
                        $delivery->project_id = $project_id;
                        $delivery->client_id = $client_id;
                        $delivery->delivered_result = $delivered_result;
                        $delivery->delivered_date = $date;
                        $bool_delivery = $delivery->save();
                        if(!$bool_delivery) throw new Exception("DK_Common__Delivery--update--fail");
                    }
                    else
                    {
                        $delivery = new DK_Common__Delivery;
                        if($client)
                        {
                            $delivery_data["company_id"] = $client->company_id;
                            $delivery_data["channel_id"] = $client->channel_id;
                            $delivery_data["business_id"] = $client->business_id;
                        }
                        $delivery_data["order_category"] = $item->order_category;
                        $delivery_data["delivery_type"] = 1;
                        $delivery_data["project_id"] = $project_id;
                        $delivery_data["client_id"] = $client_id;
                        $delivery_data["original_project_id"] = $item->project_id;
                        $delivery_data["order_id"] = $item->id;
                        $delivery_data["client_type"] = $item->client_type;
                        $delivery_data["client_phone"] = $item->client_phone;
                        $delivery_data["delivered_result"] = $delivered_result;
                        $delivery_data["delivered_date"] = $date;
                        $delivery_data["creator_id"] = $me->id;

                        $bool_delivery = $delivery->fill($delivery_data)->save();
                        if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");
                    }

                    $item->delivery_id = $delivery->id;
                    $item->delivered_project_id = $project_id;
                    $item->delivered_client_id = $client_id;
                    $item->deliverer_id = $me->id;
                    $item->delivered_status = 1;
                    $item->delivered_result = $delivered_result;
//                $item->delivered_description = $delivered_description;
                    $item->delivered_date = $date;
                    $item->delivered_at = $time;
                    $bool = $item->save();
                    if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                }
                else
                {

                    $item->deliverer_id = $me->id;
                    $item->delivered_status = $is_delivery;
                    $item->delivered_result = $delivered_result;
//                $item->delivered_description = $non_delivery_reason;
                    $item->delivered_date = $date;
                    $item->delivered_at = $time;
                    $bool = $item->save();
                    if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                }
            }

            $record = new DK_Common__Order__Operation_Record;
            $bool_record = $record->fill($record_data)->save();
            if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");

            DB::commit();


            // 自动分发
//            if($is_delivery == 1)
//            {
//                $client = DK_Common__Client::find($client_id);
//                if($client->is_automatic_dispatching == 1)
//                {
////                dd($client_id);
//                    AutomaticDispatchingJob::dispatch($client->id);
//                }
//            }

            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】批量-交付
    public function o1__order__bulk_delivering_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
//            'project_id.required' => 'project_id.required.',
//            'client_id.required' => 'client_id.required.',
//            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
//            'project_id' => 'required',
//            'client_id' => 'required',
//            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--bulk-delivering--save') return response_error([],"参数[operate]有误！");
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


        $delivered_result = $post_data["delivered_result"];
        if(!in_array($delivered_result,config('dk.common-config.delivered_result'))) return response_error([],"交付结果参数有误！");


        $project_id = (int)$post_data["project_id"];
        $client_id = (int)$post_data["client_id"];
        if($project_id > 0)
        {
            $project = DK_Common__Project::find($project_id);
            if(!$project) return response_error([],"选择交付的项目不存在！");
        }
        else return response_error([],"选择交付项目！");
        if($client_id > 0)
        {
            $client = DK_Common__Client::find($client_id);
            if(!$client) return response_error([],"选择交付的客户不存在！");
        }
        else return response_error([],"选择交付客户！");


        $sorted = collect($ids_array)->sort();


        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $count = 0;
            $msg = '';
            $ids = [];

            foreach($sorted as $key => $id)
            {
                $delivered_result = $post_data["delivered_result"];

                $is_next = 0;
                $is_delivery = 0;
                $non_delivered_result = '';
                $non_delivery_reason = '';

//                $item = DK_Common__Order::withTrashed()->find($id);
                $item = DK_Common__Order::find($id);
                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
                $client_phone = $item->client_phone;
                $order_category = $item->order_category;


                $is_next = 1;

                // [判断]【工单】是否审核
                if($is_next == 1)
                {
                    if($item->inspected_status != 1)
                    {
                        // 【工单】未审核
                        $is_next = 0;
                        $is_delivery = 0;
                        $non_delivered_result = '未交付';
                        $non_delivery_reason = '工单未审核';
                    }
                    else
                    {
                        // 【工单】已审核
                        if(in_array($delivered_result,['正常交付','折扣交付','郊区交付','内部交付']))
                        {
                            // 交付
                            $is_next = 1;
                            $is_delivery = 1;
                        }
                        else if(in_array($delivered_result,['待交付','隔日交付']))
                        {
                            // 隔日交付
                            if($item->delivered_status == 1)
                            {
                                $is_next = 0;
                                $is_delivery = 9;
                                $non_delivered_result = '不操作';
                                $non_delivery_reason = '工单已交付，更改非有效交付结果';
                            }
                            else
                            {
                                $is_next = 0;
                                $is_delivery = 9;
                                $non_delivered_result = '';
                                $non_delivery_reason = '';
                            }
                        }
                        else
                        {
                            // 非交付
                            $is_next = 0;
                            $is_delivery = 91;
                            $non_delivered_result = '未交付';
                            $non_delivery_reason = '非有效交付结果';
                        }
                    }
                }


                // [判断]【工单】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        $non_delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivered_result = '交付失败';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $delivered_result = '重复';
                                $non_delivered_result = '交付失败';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【导入】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        $non_delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivered_result = '交付失败';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $delivered_result = '重复';
                                $non_delivered_result = '交付失败';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【交付】是否重复
                if($is_next == 1)
                {
                    $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                        ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('project_id',$project_id)->orWhere('client_id',$client_id);
                        })
                        ->where('id','<>',$item->delivery_id)
                        ->get();
                    if(count($is_delivered_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        $non_delivered_result = '交付失败';
                        foreach($is_delivered_list as $d)
                        {
                            // 判断项目
                            if($d->project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivery_reason = '【交付项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($d->client_id == $client_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【交付客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                $before = $item->delivered_result;
                $before = !empty($before) ? $before : '';


                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 71;
                $record_data["operate_type"] = 11;
                $record_data["column_name"] = "delivered_result";

                $record_content = [];

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '员工操作';
                    $record_row['field'] = 'item_delivering';
                    $record_row['before'] = '';
                    $record_row['after'] = '批量·交付';
                    $record_content[] = $record_row;
                }
                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '操作时间';
                    $record_row['field'] = 'delivered_time';
                    $record_row['before'] = '';
                    $record_row['after'] = $datetime;
                    $record_content[] = $record_row;
                }

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '交付项目';
                    $record_row['field'] = 'project_id';
                    $record_row['before'] = '';
                    if($project)
                    {
                        $record_row['value'] = $project_id;
                        $record_row['after'] = $project->name.'('.$project_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->project_id;
                    }
                    $record_content[] = $record_row;
                }

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '交付客户';
                    $record_row['field'] = 'client_id';
                    $record_row['before'] = '';
                    if($client)
                    {
                        $record_row['value'] = $client_id;
                        $record_row['after'] = $client->name.'('.$client_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->client_id;
                    }
                    $record_content[] = $record_row;
                }


                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '交付结果';
                    $record_row['field'] = 'delivered_result';
                    $record_row['code'] = '';
                    $record_row['before'] = $before;
                    $record_row['after'] = $delivered_result;
                    $record_content[] = $record_row;
                }

                if($non_delivered_result)
                {
                    $record_row = [];
                    $record_row['title'] = '交付情况';
                    $record_row['field'] = 'non_delivered_result';
                    $record_row['before'] = '';
                    $record_row['after'] = $non_delivered_result;
                    $record_content[] = $record_row;
                }

                if($non_delivery_reason)
                {
                    $record_row = [];
                    $record_row['title'] = '结果说明';
                    $record_row['field'] = 'non_delivery_reason';
                    $record_row['before'] = '';
                    $record_row['after'] = $non_delivery_reason;
                    $record_content[] = $record_row;
                }

                $record_data["content"] = json_encode($record_content);



                if($is_delivery > 0)
                {
                    if($is_delivery == 1)
                    {
                        $delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$item->id])->first();
                        if($delivery)
                        {
                            if($client)
                            {
                                $delivery->company_id = $client->company_id;
                                $delivery->channel_id = $client->channel_id;
                                $delivery->business_id = $client->business_id;
                            }
                            $delivery->project_id = $project_id;
                            $delivery->client_id = $client_id;
                            $delivery->delivered_result = $delivered_result;
                            $delivery->delivered_date = $date;
                            $bool_delivery = $delivery->save();
                            if(!$bool_delivery) throw new Exception("DK_Common__Delivery--update--fail");
                        }
                        else
                        {
                            $delivery = new DK_Common__Delivery;
                            if($client)
                            {
                                $delivery_data["company_id"] = $client->company_id;
                                $delivery_data["channel_id"] = $client->channel_id;
                                $delivery_data["business_id"] = $client->business_id;
                            }
                            $delivery_data["order_category"] = $item->order_category;
                            $delivery_data["delivery_type"] = 1;
                            $delivery_data["project_id"] = $project_id;
                            $delivery_data["client_id"] = $client_id;
                            $delivery_data["original_project_id"] = $item->project_id;
                            $delivery_data["order_id"] = $item->id;
                            $delivery_data["client_type"] = $item->client_type;
                            $delivery_data["client_phone"] = $item->client_phone;
                            $delivery_data["delivered_result"] = $delivered_result;
                            $delivery_data["delivered_date"] = $date;
                            $delivery_data["creator_id"] = $me->id;

                            $bool_delivery = $delivery->fill($delivery_data)->save();
                            if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");
                        }

                        $item->delivery_id = $delivery->id;
                        $item->delivered_project_id = $project_id;
                        $item->delivered_client_id = $client_id;
                        $item->deliverer_id = $me->id;
                        $item->delivered_status = 1;
                        $item->delivered_result = $delivered_result;
                        $item->delivered_date = $date;
                        $item->delivered_at = $time;
                        $bool = $item->save();
                        if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                    }
                    else
                    {

                        if($item->delivered_status != 1)
                        {
                            $item->deliverer_id = $me->id;
                            $item->delivered_status = $is_delivery;
                            $item->delivered_result = $delivered_result;
                            $item->delivered_date = $date;
                            $item->delivered_at = $time;
                            $bool = $item->save();
                            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                        }
                    }
                }

                $record = new DK_Common__Order__Operation_Record;
                $bool_record = $record->fill($record_data)->save();
                if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");



                $count += 1;
                $ids[] = $id;

            }


            DB::commit();


//            $client = DK_Common__Client::find($delivered_client_id);
//            if($client->is_automatic_dispatching == 1)
//            {
//                AutomaticDispatchingJob::dispatch($client->id);
//            }



            $item_list = DK_Common__Order::with([
                'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
                'delivered_project_er'=>function($query) { $query->select('id','name','alias_name'); },
                'delivered_client_er'=>function($query) { $query->select('id','name'); },
            ])
                ->whereIn('id',$ids)
                ->get();

            return response_success(['ids'=>$ids,'item_list'=>$item_list],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }



//        // 启动数据库事务
//        DB::beginTransaction();
//        try
//        {
//            foreach($ids_array as $key => $id)
//            {
//
//                $item = DK_Common__Order::withTrashed()->find($id);
//                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
//
//                if(in_array($client_id,['-1','0',-1,0]))
//                {
//                    $project = DK_Common__Project::find($item->project_id);
//                    if($project->client_id != 0)
//                    {
//                        $delivered_client_id = $project->client_id;
//                    }
//                    else $delivered_client_id = 0;
//                }
//                else
//                {
//                    $delivered_client_id = $client_id;
//                }
//
//                $is_new = 1;
//                if($is_new == 1)
//                {
//                    $client = DK_Common__Client::find($delivered_client_id);
//                    $is_automatic_dispatching = $client->is_automatic_dispatching;
//                    if($is_automatic_dispatching == 1)
//                    {
//
//                        $staff_list = DK_Common__Client_User::select('id','client_id','is_take_order','is_take_order_date','is_take_order_datetime')
//                            ->where('client_id',$delivered_client_id)
//                            ->where('is_take_order',1)
//                            ->where('is_take_order_date',date('Y-m-d'))
//                            ->orderBy('is_take_order_datetime','asc')
//                            ->get();
//                        $staff_list = $staff_list->values(); // 重置索引确保从0开始
//                        $staffCount = $staff_list->count();
//                        if($staffCount > 0)
//                        {
//                            // 使用原子锁避免并发冲突
//                            $lock = Cache::lock("client:{$delivered_client_id}:assign_lock", 10);
//                            if (!$lock->get())
//                            {
//                                dd(1);
//                            }
//                            else
//                                {
//                                    // 尝试获取锁，最多等待5秒
//                                    $lock->block(5); // 这里会阻塞直到获取锁或超时
//
//                                    // 从缓存获取上次位置（不存在则初始化为0）
//                                    $lastIndex = Cache::get("client:{$delivered_client_id}:last_staff_index", 0);
//                                    $currentIndex = $lastIndex % $staffCount;
//                                    $newIndex = $currentIndex;
//
//                                    $staff = $staff_list[$currentIndex];
//                                    $pivot_delivery->client_staff_id = $staff->id;
//                                    $pivot_delivery->save();
//
//                                    // 计算下一个索引
//                                    $currentIndex = ($currentIndex + 1) % $staffCount;
//                                    $newIndex = $currentIndex; // 记录最后的下一个位置
//
//                                    // 将新位置写入缓存（有效期10小时）
//                                    Cache::put(
//                                        "client:{$delivered_client_id}:last_staff_index",
//                                        $newIndex,
//                                        now()->addHours(10)
//                                    );
//
//                                    optional($lock)->release(); // 确保无论如何都释放锁
//
//                            }
//
//                        }
//                    }
//                }
//            }
//
//            DB::commit();
//            return response_success([]);
//        }
//        catch (Exception $e)
//        {
//            DB::rollback();
////            dd(2);
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//            $msg = '操作失败，请重试！';
//            $msg = $e->getMessage();
////                        exit($e->getMessage());
//            return response_fail([],$msg);
//        }
//        finally
//        {
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//        }


    }

    // 【工单】交付（一键交付-傻瓜式交付）
    public function o1__order__item_delivering_save__by_fool($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-delivering-save--by-fool') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
        $client_phone = $item->client_phone;
        $order_category = $item->order_category;

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


        $is_next = 0;
        $is_delivery = 0;
        $delivered_result = '';
        $non_delivery_reason = '';



        // [判断]【工单】是否交付过
        if($item->delivered_status != 0)
        {
            $is_next = 0;
            $is_delivery = 0;
            $delivered_result = '不操作';
            $non_delivery_reason = '已交付过，不再交付';
        }
        else
        {
            $is_next = 1;
        }


        // [判断]【工单】是否审核
        if($is_next == 1)
        {
            if($item->inspected_status != 1)
            {
                // 【工单】未审核
    //            return response_error([],"请先审核工单！");
                $is_next = 0;
                $is_delivery = 0;
                $delivered_result = '交付失败';
                $non_delivery_reason = '工单未审核';
            }
            else
            {
                // 【工单】已审核
                $is_next = 1;
                if($item->inspected_result == "通过")
                {
                    $is_delivery = 1;
                    $delivered_result = '正常交付';
                }
                else if($item->inspected_result == "折扣通过")
                {
                    $is_delivery = 1;
                    $delivered_result = '折扣交付';
                }
                else if($item->inspected_result == "郊区通过")
                {
                    $is_delivery = 1;
                    $delivered_result = '郊区交付';
                }
                else if($item->inspected_result == "内部通过")
                {
                    $is_delivery = 1;
                    $delivered_result = '内部交付';
                }
                else if($item->inspected_result == "不合格")
                {
                    $is_delivery = 1;
                    $delivered_result = '正常交付';
                }
                else
                {
                    $is_next = 1;
                    $is_delivery = 91;
                    $delivered_result = '不交付';
                    $non_delivery_reason = '非有效单';
                }
            }
        }


        // [判断]【项目】是否存在
        if($is_next == 1)
        {
            $project_id = $item->project_id;
            $project = DK_Common__Project::find($project_id);
            if(!$project)
            {
//            return response_error([],"项目不存在！");
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '项目不存在！';
            }
        }

        // [判断]【客户】是否存在
        if($is_next == 1)
        {
            $client_id = $project->client_id;
            $client = DK_Common__Client::find($client_id);
            if(!$client)
            {
//            return response_error([],"客户不存在！");
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '客户不存在！';
            }
        }


        // [判断]【工单】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($project_id,$client_id) {
                    $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                })
                ->where('id','<>',$id)
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $project_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $client_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【导入】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($project_id,$client_id) {
                    $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                })
                ->where('id','<>',$id)
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $project_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $client_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【交付】是否重复
        if($is_next == 1)
        {
            $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                ->where(function ($query) use($project_id,$client_id) {
                    $query->where('project_id',$project_id)->orWhere('client_id',$client_id);
                })
                ->where('id','<>',$item->delivery_id)
                ->get();
            if(count($is_delivered_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_delivered_list as $d)
                {
                    // 判断项目
                    if($d->project_id == $project_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【交付项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($d->client_id == $client_id)
                    {
                        $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【交付客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        $before = $item->delivered_result;
        $before = !empty($before) ? $before : '';


        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 71;
        $record_data["operate_type"] = 9;
        $record_data["column_name"] = "delivered_result";

        $record_content = [];

        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_delivering';
            $record_row['before'] = '';
            $record_row['after'] = '一键交付';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '操作时间';
            $record_row['field'] = 'delivered_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '交付项目';
            $record_row['field'] = 'project_id';
            $record_row['before'] = '';
            if($project)
            {
                $record_row['value'] = $project_id;
                $record_row['after'] = $project->name.'('.$project_id.')';
            }
            else
            {
                $record_row['after'] = $item->project_id;
            }
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '交付客户';
            $record_row['field'] = 'client_id';
            $record_row['before'] = '';
            if($client)
            {
                $record_row['value'] = $client_id;
                $record_row['after'] = $client->name.'('.$client_id.')';
            }
            else
            {
                $record_row['after'] = $item->client_id;
            }
            $record_content[] = $record_row;
        }


        if($is_delivery > 0)
        {
            $record_row = [];
            $record_row['title'] = '交付结果';
            $record_row['field'] = 'delivered_result';
            $record_row['code'] = '';
            $record_row['before'] = $before;
            $record_row['after'] = $delivered_result;
            $record_content[] = $record_row;
        }
        else
        {
            $record_row = [];
            $record_row['title'] = '交付情况';
            $record_row['field'] = 'delivered_result';
            $record_row['code'] = '';
            $record_row['before'] = '';
            $record_row['after'] = $delivered_result;
            $record_content[] = $record_row;
        }

        if($non_delivery_reason)
        {
            $record_row = [];
            $record_row['title'] = '结果说明';
            $record_row['field'] = 'delivered_description';
            $record_row['before'] = '';
            $record_row['after'] = $non_delivery_reason;
            $record_content[] = $record_row;
        }

        $record_data["content"] = json_encode($record_content);


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($is_delivery > 0)
            {
                if($is_delivery == 1)
                {
                    $delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$item->id])->first();
                    if($delivery)
                    {
                        if($client)
                        {
                            $delivery->company_id = $client->company_id;
                            $delivery->channel_id = $client->channel_id;
                            $delivery->business_id = $client->business_id;
                        }
                        $delivery->project_id = $project_id;
                        $delivery->client_id = $client_id;
                        $delivery->delivered_result = $delivered_result;
                        $delivery->delivered_date = $date;
                        $bool_delivery = $delivery->save();
                        if(!$bool_delivery) throw new Exception("DK_Common__Delivery--update--fail");
                    }
                    else
                    {
                        $delivery = new DK_Common__Delivery;
                        if($client)
                        {
                            $delivery_data["company_id"] = $client->company_id;
                            $delivery_data["channel_id"] = $client->channel_id;
                            $delivery_data["business_id"] = $client->business_id;
                        }
                        $delivery_data["order_category"] = $item->order_category;
                        $delivery_data["delivery_type"] = 1;
                        $delivery_data["project_id"] = $project_id;
                        $delivery_data["client_id"] = $client_id;
                        $delivery_data["original_project_id"] = $item->project_id;
                        $delivery_data["order_id"] = $item->id;
                        $delivery_data["client_type"] = $item->client_type;
                        $delivery_data["client_phone"] = $item->client_phone;
                        $delivery_data["delivered_result"] = $delivered_result;
                        $delivery_data["delivered_date"] = $date;
                        $delivery_data["creator_id"] = $me->id;

                        $bool_delivery = $delivery->fill($delivery_data)->save();
                        if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");
                    }

                    $item->delivery_id = $delivery->id;
                    $item->delivered_project_id = $project_id;
                    $item->delivered_client_id = $client_id;
                    $item->deliverer_id = $me->id;
                    $item->delivered_status = 1;
                    $item->delivered_result = $delivered_result;
//                $item->delivered_description = $delivered_description;
                    $item->delivered_date = $date;
                    $item->delivered_at = $time;
                    $bool = $item->save();
                    if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                }
                else
                {

                    $item->deliverer_id = $me->id;
                    $item->delivered_status = $is_delivery;
                    $item->delivered_result = $delivered_result;
//                $item->delivered_description = $non_delivery_reason;
                    $item->delivered_date = $date;
                    $item->delivered_at = $time;
                    $bool = $item->save();
                    if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                }
            }

            $record = new DK_Common__Order__Operation_Record;
            $bool_record = $record->fill($record_data)->save();
            if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");

            DB::commit();


            // 自动分发
            if($is_delivery == 1)
            {
                $client = DK_Common__Client::find($client_id);
                if($client->is_automatic_dispatching == 1)
                {
//                dd($client_id);
                    AutomaticDispatchingJob::dispatch($client->id);
                }
            }

            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】批量-交付（一键交付-傻瓜式交付）
    public function o1__order__bulk_delivering_save__by_fool($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
//            'project_id.required' => 'project_id.required.',
//            'client_id.required' => 'client_id.required.',
//            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
//            'project_id' => 'required',
//            'client_id' => 'required',
//            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--bulk-delivering-save--by-fool') return response_error([],"参数[operate]有误！");
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $item_list = [];


        $sorted = collect($ids_array)->sort();

        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $count = 0;
            $msg = '';
            $ids = [];

            foreach($sorted as $key => $id)
            {
                $is_next = 0;
                $is_delivery = 0;
                $delivered_result = '';
                $non_delivery_reason = '';

//                $item = DK_Common__Order::withTrashed()->find($id);
                $item = DK_Common__Order::find($id);
                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
                $client_phone = $item->client_phone;
                $order_category = $item->order_category;


                if($item->delivered_status != 0)
                {
                    $is_next = 0;
                    $is_delivery = 0;
                    $delivered_result = '不操作';
                    $non_delivery_reason = '已交付过，不再交付';
                }
                else
                {
                    $is_next = 1;
                }


                // [判断]【工单】是否审核
                if($is_next == 1)
                {
                    if($item->inspected_status != 1)
                    {
                        // 【工单】未审核
                        $is_next = 0;
                        $is_delivery = 0;
                        $delivered_result = '交付失败';
                        $non_delivery_reason = '工单未审核';
                    }
                    else
                    {
                        // 【工单】已审核
                        $is_next = 1;
                        if($item->inspected_result == "通过")
                        {
                            $is_delivery = 1;
                            $delivered_result = '正常交付';
                        }
                        else if($item->inspected_result == "折扣通过")
                        {
                            $is_delivery = 1;
                            $delivered_result = '折扣交付';
                        }
                        else if($item->inspected_result == "郊区通过")
                        {
                            $is_delivery = 1;
                            $delivered_result = '郊区交付';
                        }
                        else if($item->inspected_result == "内部通过")
                        {
                            $is_delivery = 1;
                            $delivered_result = '内部交付';
                        }
                        else if($item->inspected_result == "不合格")
                        {
                            $is_delivery = 1;
                            $delivered_result = '正常交付';
                        }
                        else
                        {
                            $is_next = 1;
                            $is_delivery = 91;
                            $delivered_result = '不交付';
                            $non_delivery_reason = '非有效单';
                        }
                    }
                }


                // [判断]【项目】是否存在
                if($is_next == 1)
                {
                    $project_id = $item->project_id;
                    $project = DK_Common__Project::find($project_id);
                    if(!$project)
                    {
//            return response_error([],"项目不存在！");
                        $is_next = 0;
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        $non_delivery_reason = '项目不存在！';
                    }
                }

                // [判断]【客户】是否存在
                if($is_next == 1)
                {
                    $client_id = $project->client_id;
                    $client = DK_Common__Client::find($client_id);
                    if(!$client)
                    {
//            return response_error([],"客户不存在！");
                        $is_next = 0;
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        $non_delivery_reason = '客户不存在！';
                    }
                }


                // [判断]【工单】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
//                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【导入】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
//                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【交付】是否重复
                if($is_next == 1)
                {
                    $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                        ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('project_id',$project_id)->orWhere('client_id',$client_id);
                        })
                        ->where('id','<>',$item->delivery_id)
                        ->get();
                    if(count($is_delivered_list) > 0)
                    {
                        $is_delivery = 99;
                        $delivered_result = '交付失败';
                        foreach($is_delivered_list as $d)
                        {
                            // 判断项目
                            if($d->project_id == $project_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '项目·重复';
                                $non_delivery_reason = '【交付项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($d->client_id == $client_id)
                            {
                                $delivered_result = '重复';
//                        $delivered_result = '客户·重复';
                                $non_delivery_reason = '【交付客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                $before = $item->delivered_result;
                $before = !empty($before) ? $before : '';


                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 71;
                $record_data["operate_type"] = 19;
                $record_data["column_name"] = "delivered_result";

                $record_content = [];

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '员工操作';
                    $record_row['field'] = 'item_delivering';
                    $record_row['before'] = '';
                    $record_row['after'] = '一键交付';
                    $record_content[] = $record_row;
                }
                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '操作时间';
                    $record_row['field'] = 'delivered_time';
                    $record_row['before'] = '';
                    $record_row['after'] = $datetime;
                    $record_content[] = $record_row;
                }

                if($is_next == 1)
                {
                    $record_row = [];
                    $record_row['title'] = '交付项目';
                    $record_row['field'] = 'project_id';
                    $record_row['before'] = '';
                    if($project)
                    {
                        $record_row['value'] = $project_id;
                        $record_row['after'] = $project->name.'('.$project_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->project_id;
                    }
                    $record_content[] = $record_row;
                }

                if($is_next == 1)
                {
                    $record_row = [];
                    $record_row['title'] = '交付客户';
                    $record_row['field'] = 'client_id';
                    $record_row['before'] = '';
                    if($client)
                    {
                        $record_row['value'] = $client_id;
                        $record_row['after'] = $client->name.'('.$client_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->client_id;
                    }
                    $record_content[] = $record_row;
                }


                if($is_delivery > 0)
                {
                    $record_row = [];
                    $record_row['title'] = '交付结果';
                    $record_row['field'] = 'delivered_result';
                    $record_row['code'] = '';
                    $record_row['before'] = $before;
                    $record_row['after'] = $delivered_result;
                    $record_content[] = $record_row;
                }
                else
                {
                    $record_row = [];
                    $record_row['title'] = '交付情况';
                    $record_row['field'] = 'delivered_result';
                    $record_row['code'] = '';
                    $record_row['before'] = '';
                    $record_row['after'] = $delivered_result;
                    $record_content[] = $record_row;
                }

                if($non_delivery_reason)
                {
                    $record_row = [];
                    $record_row['title'] = '结果说明';
                    $record_row['field'] = 'delivered_description';
                    $record_row['before'] = '';
                    $record_row['after'] = $non_delivery_reason;
                    $record_content[] = $record_row;
                }

                $record_data["content"] = json_encode($record_content);



                if($is_delivery > 0)
                {
                    if($is_delivery == 1)
                    {
                        $delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$item->id])->first();
                        if($delivery)
                        {
                            if($client)
                            {
                                $delivery->company_id = $client->company_id;
                                $delivery->channel_id = $client->channel_id;
                                $delivery->business_id = $client->business_id;
                            }
                            $delivery->project_id = $project_id;
                            $delivery->client_id = $client_id;
                            $delivery->delivered_result = $delivered_result;
                            $delivery->delivered_date = $date;
                            $bool_delivery = $delivery->save();
                            if(!$bool_delivery) throw new Exception("DK_Common__Delivery--update--fail");
                        }
                        else
                        {
                            $delivery = new DK_Common__Delivery;
                            if($client)
                            {
                                $delivery_data["company_id"] = $client->company_id;
                                $delivery_data["channel_id"] = $client->channel_id;
                                $delivery_data["business_id"] = $client->business_id;
                            }
                            $delivery_data["order_category"] = $item->order_category;
                            $delivery_data["delivery_type"] = 1;
                            $delivery_data["project_id"] = $project_id;
                            $delivery_data["client_id"] = $client_id;
                            $delivery_data["original_project_id"] = $item->project_id;
                            $delivery_data["order_id"] = $item->id;
                            $delivery_data["client_type"] = $item->client_type;
                            $delivery_data["client_phone"] = $item->client_phone;
                            $delivery_data["delivered_result"] = $delivered_result;
                            $delivery_data["delivered_date"] = $date;
                            $delivery_data["creator_id"] = $me->id;

                            $bool_delivery = $delivery->fill($delivery_data)->save();
                            if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");
                        }

                        $item->delivery_id = $delivery->id;
                        $item->delivered_project_id = $project_id;
                        $item->delivered_client_id = $client_id;
                        $item->deliverer_id = $me->id;
                        $item->delivered_status = 1;
                        $item->delivered_result = $delivered_result;
//                $item->delivered_description = $delivered_description;
                        $item->delivered_date = $date;
                        $item->delivered_at = $time;
                        $bool = $item->save();
                        if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                    }
                    else
                    {

                        $item->deliverer_id = $me->id;
                        $item->delivered_status = $is_delivery;
                        $item->delivered_result = $delivered_result;
//                $item->delivered_description = $non_delivery_reason;
                        $item->delivered_date = $date;
                        $item->delivered_at = $time;
                        $bool = $item->save();
                        if(!$bool) throw new Exception("DK_Common__Order--update--fail");
                    }
                }

                $record = new DK_Common__Order__Operation_Record;
                $bool_record = $record->fill($record_data)->save();
                if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");



                $count += 1;
                $ids[] = $id;
//                $item->load([
//                    'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
//                    'delivered_project_er'=>function($query) { $query->select('id','name','alias_name'); },
//                    'delivered_client_er'=>function($query) { $query->select('id','name'); },
//                    ]);
//                $item_list[] = $item;

            }


            DB::commit();


//            $client = DK_Common__Client::find($delivered_client_id);
//            if($client->is_automatic_dispatching == 1)
//            {
//                AutomaticDispatchingJob::dispatch($client->id);
//            }

            $item_list = DK_Common__Order::with([
                    'project_er'=>function($query) { $query->select('id','name','alias_name','is_distributive'); },
                    'delivered_project_er'=>function($query) { $query->select('id','name','alias_name'); },
                    'delivered_client_er'=>function($query) { $query->select('id','name'); },
                ])
                ->whereIn('id',$ids)
                ->get();

            return response_success(['ids'=>$ids,'item_list'=>$item_list],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }


    }

    // 【工单】交付
    public function o1__order__item_distributing_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-distributing') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

//        $item = DK_Common__Order::withTrashed()->find($id);
        $item = DK_Common__Order::find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
        $client_phone = $item->client_phone;
        $order_category = $item->order_category;

        $this->get_me();
        $me = $this->me;

        // [判断]操作权限
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");
//        if(in_array($me->staff_position,[99]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $is_next = 0;
        $is_delivery = 0;
        $delivered_result = '';
        $non_delivery_reason = '';


        $delivered_result = $post_data["order-item-distributing--delivered-result"];
        if(!in_array($delivered_result,config('dk.common-config.delivered_result'))) return response_error([],"交付结果参数有误！");


        // [判断]交付结果
        if(in_array($delivered_result,['正常交付','折扣交付','郊区交付','内部交付']))
        {
            // 立即交付
            $is_next = 1;
            $is_delivery = 1;
        }
        else if(in_array($delivered_result,['隔日交付']))
        {
            // 隔日交付
            $is_next = 0;
            $is_delivery = 9;
        }
        else
        {
            // 不交付
            $is_next = 0;
            $is_delivery = 91;
        }


        // [获取]参数
        $project_id = !empty($post_data["project_id"]) ? (int)$post_data["project_id"] : 0;
        $client_id = !empty($post_data["client_id"]) ? (int)$post_data["client_id"] : 0;
        $delivered_description = $post_data["order-item-distributing--description"];
//        $recording_address = $post_data["order-item-distributing--recording-address"];
//        $is_distributive_condition = $post_data["is_distributive_condition"];


        // [设置]交付项目&客户id
        $delivered_project_id = 0;
        $delivered_client_id = 0;


        if($project_id > 0)
        {
            $delivered_project_id = $project_id;
        }
        else
        {
            $delivered_project_id = $item->project_id;
        }


        // [判断]【项目】是否存在
        if($is_next == 1)
        {
            if($delivered_project_id > 0)
            {
                $project = DK_Common__Project::find($delivered_project_id);
                if(!$project)
                {
//            return response_error([],"交付【项目】不存在！");
                    $is_next = 0;
                    $is_delivery = 99;
                    $delivered_result = '交付失败';
                    $non_delivery_reason = '项目不存在！';
                }

                if($client_id > 0)
                {
                    $delivered_client_id = $client_id;
                }
                else
                {
                    $delivered_client_id == $project->client_id;
                }
            }
            else
            {
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '交付【项目】不存在！';
            }
        }


        // [判断]【客户】是否存在
        if($is_next == 1)
        {
            if($delivered_client_id > 0)
            {
                $client = DK_Common__Client::find($delivered_client_id);
                if(!$client)
                {
//                return response_error([],"交付【客户】不存在！");
                    $is_next = 0;
                    $is_delivery = 99;
                    $delivered_result = '交付失败';
                    $non_delivery_reason = '客户不存在！';
                }
            }
            else
            {
                $is_next = 0;
                $is_delivery = 99;
                $delivered_result = '交付失败';
                $non_delivery_reason = '交付【客户】不存在！';
            }
        }


        // [判断]【工单】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('delivered_project_id',$delivered_project_id)->orWhere('delivered_client_id',$delivered_client_id);
                })
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $delivered_project_id)
                    {
                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $delivered_client_id)
                    {
                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【导入】是否重复
        if($is_next == 1)
        {
            $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                ->where('order_category',$order_category)
                ->where('client_phone',$client_phone)
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('delivered_project_id',$delivered_project_id)->orWhere('delivered_client_id',$delivered_client_id);
                })
                ->get();
            if(count($is_order_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_order_list as $o)
                {
                    // 判断项目
                    if($o->delivered_project_id == $delivered_project_id)
                    {
                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($o->delivered_client_id == $delivered_client_id)
                    {
                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }


        // [判断]【交付】是否重复
        if($is_next == 1)
        {
            $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                ->where(function ($query) use($delivered_project_id,$delivered_client_id) {
                    $query->where('project_id',$delivered_project_id)->orWhere('client_id',$delivered_client_id);
                })
                ->get();
            if(count($is_delivered_list) > 0)
            {
                $is_delivery = 99;
                $delivered_result = '交付失败';
                foreach($is_delivered_list as $d)
                {
                    // 判断项目
                    if($d->project_id == $delivered_project_id)
                    {
                        $delivered_result = '项目·重复';
                        $non_delivery_reason = '【交付项目】重复';
                        break; // 跳出循环
                    }

                    // 判断客户
                    if($d->client_id == $delivered_client_id)
                    {
                        $delivered_result = '客户·重复';
                        $non_delivery_reason = '【交付客户】重复';
                        break; // 跳出循环
                    }
                }
            }
        }




        $before = $item->delivered_result;
        $before = !empty($before) ? $before : '';


        $record_data["ip"] = Get_IP();
        $record_data["record_object"] = 1;
        $record_data["record_category"] = 1;
        $record_data["record_type"] = 1;
        $record_data["creator_id"] = $me->id;
        $record_data["order_id"] = $id;
        $record_data["operate_object"] = 1;
        $record_data["operate_category"] = 71;
        $record_data["operate_type"] = 3;
        $record_data["column_name"] = "delivered_result";

        $record_content = [];

        if(true)
        {
            $record_row = [];
            $record_row['title'] = '操作';
            $record_row['field'] = 'item_delivering';
            $record_row['before'] = '';
            $record_row['after'] = '分发';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '时间';
            $record_row['field'] = 'delivered_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '项目';
            $record_row['field'] = 'project_id';
            $record_row['before'] = '';
            if($project)
            {
                $record_row['value'] = $project_id;
                $record_row['after'] = $project->name.'('.$project_id.')';
            }
            else
            {
                $record_row['after'] = $item->project_id;
            }
            $record_content[] = $record_row;
        }

        if($is_next == 1)
        {
            $record_row = [];
            $record_row['title'] = '客户';
            $record_row['field'] = 'client_id';
            $record_row['before'] = '';
            if($client)
            {
                $record_row['value'] = $client_id;
                $record_row['after'] = $client->name.'('.$client_id.')';
            }
            else
            {
                $record_row['after'] = $item->client_id;
            }
            $record_content[] = $record_row;
        }


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '结果';
            $record_row['field'] = 'delivered_result';
            $record_row['code'] = '';
            $record_row['before'] = '';
            $record_row['after'] = $delivered_result;
            $record_content[] = $record_row;
        }

        if($non_delivery_reason)
        {
            $record_row = [];
            $record_row['title'] = '说明';
            $record_row['field'] = 'delivered_description';
            $record_row['before'] = '';
            $record_row['after'] = $non_delivery_reason;
            $record_content[] = $record_row;
        }

        $record_data["content"] = json_encode($record_content);


//        dd($is_delivery);
        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($is_delivery == 1)
            {
                $delivery = new DK_Common__Delivery;
                if($client)
                {
                    $delivery_data["company_id"] = $client->company_id;
                    $delivery_data["channel_id"] = $client->channel_id;
                    $delivery_data["business_id"] = $client->business_id;
                }
                $delivery_data["order_category"] = $item->order_category;
                $delivery_data["delivery_type"] = 11;
                $delivery_data["project_id"] = $project_id;
                $delivery_data["client_id"] = $client_id;
                $delivery_data["original_project_id"] = $item->project_id;
                $delivery_data["order_id"] = $item->id;
                $delivery_data["client_type"] = $item->client_type;
                $delivery_data["client_phone"] = $item->client_phone;
                $delivery_data["delivered_result"] = $delivered_result;
                $delivery_data["delivered_date"] = $date;
                $delivery_data["creator_id"] = $me->id;

                $bool_delivery = $delivery->fill($delivery_data)->save();
                if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");

//                $item->delivered_project_id = $project_id;
//                $item->delivered_client_id = $client_id;
//                $item->deliverer_id = $me->id;
//                $item->delivered_status = 1;
//                $item->delivered_result = $delivered_result;
////                $item->delivered_description = $delivered_description;
//                $item->delivered_date = $date;
//                $item->delivered_at = $time;
//                $bool = $item->save();
//                if(!$bool) throw new Exception("DK_Common__Order--update--fail");

            }

            $record = new DK_Common__Order__Operation_Record;
            $bool_record = $record->fill($record_data)->save();
            if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");

            DB::commit();


            // 自动分发
//            if($is_delivery == 1)
//            {
//                $client = DK_Common__Client::find($client_id);
//                if($client->is_automatic_dispatching == 1)
//                {
////                dd($client_id);
//                    AutomaticDispatchingJob::dispatch($client->id);
//                }
//            }

            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】批量-交付
    public function o1__order__bulk_distributing_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
//            'project_id.required' => 'project_id.required.',
//            'client_id.required' => 'client_id.required.',
//            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
//            'project_id' => 'required',
//            'client_id' => 'required',
//            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--bulk-distributing--save') return response_error([],"参数[operate]有误！");
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


        $delivered_result = $post_data["delivered_result"];
        if(!in_array($delivered_result,config('dk.common-config.delivered_result'))) return response_error([],"交付结果参数有误！");


        $project_id = (int)$post_data["project_id"];
        $client_id = (int)$post_data["client_id"];
        if($project_id > 0)
        {
            $project = DK_Common__Project::find($project_id);
            if(!$project) return response_error([],"选择交付的项目不存在！");
        }
        else return response_error([],"选择交付项目！");
        if($client_id > 0)
        {
            $client = DK_Common__Client::find($client_id);
            if(!$client) return response_error([],"选择交付的客户不存在！");
        }
        else return response_error([],"选择交付客户！");


        $sorted = collect($ids_array)->sort();


        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $count = 0;
            $msg = '';
            $ids = [];

            foreach($sorted as $key => $id)
            {
                $is_next = 0;
                $is_delivery = 0;
                $non_delivered_result = '';
                $non_delivery_reason = '';

//                $item = DK_Common__Order::withTrashed()->find($id);
                $item = DK_Common__Order::find($id);
                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
                $client_phone = $item->client_phone;
                $order_category = $item->order_category;


                $is_next = 1;

                // [判断]【工单】是否审核
                if($is_next == 1)
                {
                    if($item->inspected_status != 1)
                    {
                        // 【工单】未审核
                        $is_next = 0;
                        $is_delivery = 0;
                        $non_delivered_result = '未交付';
                        $non_delivery_reason = '工单未审核';
                    }
                    else
                    {
                        // 【工单】已审核
                        if(in_array($delivered_result,['正常交付','折扣交付','郊区交付','内部交付']))
                        {
                            // 交付
                            $is_next = 1;
                            $is_delivery = 1;
                        }
                        else if(in_array($delivered_result,['待交付','隔日交付']))
                        {
                            // 隔日交付
                            $is_next = 0;
                            $is_delivery = 9;
                            $non_delivered_result = '未交付';
                            $non_delivery_reason = '交付类型有误';
                        }
                        else
                        {
                            // 非交付
                            $is_next = 0;
                            $is_delivery = 91;
                            $non_delivered_result = '未交付';
                            $non_delivery_reason = '非有效交付结果';
                        }
                    }
                }


                // [判断]【工单】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_next = 0;
                        $is_delivery = 99;
//                        $delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '项目·重复';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【导入】是否重复
                if($is_next == 1)
                {
                    $is_order_list = DK_Common__Order__Import::select('id','order_category','client_phone','delivered_project_id','delivered_client_id')
                        ->where('order_category',$order_category)
                        ->where('client_phone',$client_phone)
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('delivered_project_id',$project_id)->orWhere('delivered_client_id',$client_id);
                        })
                        ->where('id','<>',$id)
                        ->get();
                    if(count($is_order_list) > 0)
                    {
                        $is_next = 0;
                        $is_delivery = 99;
//                        $delivered_result = '交付失败';
                        foreach($is_order_list as $o)
                        {
                            // 判断项目
                            if($o->delivered_project_id == $project_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '项目·重复';
                                $non_delivery_reason = '【项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($o->delivered_client_id == $client_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '客户·重复';
                                $non_delivery_reason = '【客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                // [判断]【交付】是否重复
                if($is_next == 1)
                {
                    $is_delivered_list = DK_Common__Delivery::select('id','order_category','client_phone','project_id','client_id')
                        ->where(['order_category'=>$order_category,'client_phone'=>$client_phone])
                        ->where(function ($query) use($project_id,$client_id) {
                            $query->where('project_id',$project_id)->orWhere('client_id',$client_id);
                        })
                        ->get();
                    if(count($is_delivered_list) > 0)
                    {
                        $is_next = 0;
                        $is_delivery = 99;
//                        $delivered_result = '交付失败';
                        foreach($is_delivered_list as $d)
                        {
                            // 判断项目
                            if($d->project_id == $project_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '项目·重复';
                                $non_delivery_reason = '【交付项目】重复';
                                break; // 跳出循环
                            }

                            // 判断客户
                            if($d->client_id == $client_id)
                            {
                                $non_delivered_result = '交付失败';
//                                $delivered_result = '重复';
//                                $delivered_result = '客户·重复';
                                $non_delivery_reason = '【交付客户】重复';
                                break; // 跳出循环
                            }
                        }
                    }
                }


                $before = $item->delivered_result;
                $before = !empty($before) ? $before : '';


                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 1;
                $record_data["record_category"] = 1;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 1;
                $record_data["operate_category"] = 71;
                $record_data["operate_type"] = 13;
                $record_data["column_name"] = "delivered_result";

                $record_content = [];

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '员工操作';
                    $record_row['field'] = 'item_delivering';
                    $record_row['before'] = '';
                    $record_row['after'] = '批量·分发';
                    $record_content[] = $record_row;
                }
                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '操作时间';
                    $record_row['field'] = 'delivered_time';
                    $record_row['before'] = '';
                    $record_row['after'] = $datetime;
                    $record_content[] = $record_row;
                }

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '分发项目';
                    $record_row['field'] = 'project_id';
                    $record_row['before'] = '';
                    if($project)
                    {
                        $record_row['value'] = $project_id;
                        $record_row['after'] = $project->name.'('.$project_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->project_id;
                    }
                    $record_content[] = $record_row;
                }

                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '分发客户';
                    $record_row['field'] = 'client_id';
                    $record_row['before'] = '';
                    if($client)
                    {
                        $record_row['value'] = $client_id;
                        $record_row['after'] = $client->name.'('.$client_id.')';
                    }
                    else
                    {
                        $record_row['after'] = $item->client_id;
                    }
                    $record_content[] = $record_row;
                }


                if(true)
                {
                    $record_row = [];
                    $record_row['title'] = '分发结果';
                    $record_row['field'] = 'delivered_result';
                    $record_row['code'] = '';
                    $record_row['before'] = '';
                    $record_row['after'] = $delivered_result;
                    $record_content[] = $record_row;
                }

                if($non_delivered_result)
                {
                    $record_row = [];
                    $record_row['title'] = '交付情况';
                    $record_row['field'] = 'non_delivered_result';
                    $record_row['before'] = '';
                    $record_row['after'] = $non_delivered_result;
                    $record_content[] = $record_row;
                }

                if($non_delivery_reason)
                {
                    $record_row = [];
                    $record_row['title'] = '结果说明';
                    $record_row['field'] = 'non_delivery_reason';
                    $record_row['before'] = '';
                    $record_row['after'] = $non_delivery_reason;
                    $record_content[] = $record_row;
                }

                $record_data["content"] = json_encode($record_content);


                if($is_delivery == 1)
                {
                    $delivery = new DK_Common__Delivery;
                    if($client)
                    {
                        $delivery_data["company_id"] = $client->company_id;
                        $delivery_data["channel_id"] = $client->channel_id;
                        $delivery_data["business_id"] = $client->business_id;
                    }
                    $delivery_data["order_category"] = $item->order_category;
                    $delivery_data["delivery_type"] = 11;
                    $delivery_data["project_id"] = $project_id;
                    $delivery_data["client_id"] = $client_id;
                    $delivery_data["original_project_id"] = $item->project_id;
                    $delivery_data["order_id"] = $item->id;
                    $delivery_data["client_type"] = $item->client_type;
                    $delivery_data["client_phone"] = $item->client_phone;
                    $delivery_data["delivered_result"] = $delivered_result;
                    $delivery_data["delivered_date"] = $date;
                    $delivery_data["creator_id"] = $me->id;

                    $bool_delivery = $delivery->fill($delivery_data)->save();
                    if(!$bool_delivery) throw new Exception("DK_Common__Delivery--insert--fail");
                }


                $record = new DK_Common__Order__Operation_Record;
                $bool_record = $record->fill($record_data)->save();
                if(!$bool_record) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");



                $count += 1;
                $ids[] = $id;

            }


            DB::commit();


//            $client = DK_Common__Client::find($delivered_client_id);
//            if($client->is_automatic_dispatching == 1)
//            {
//                AutomaticDispatchingJob::dispatch($client->id);
//            }

            return response_success(['ids'=>$ids],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }



//        // 启动数据库事务
//        DB::beginTransaction();
//        try
//        {
//            foreach($ids_array as $key => $id)
//            {
//
//                $item = DK_Common__Order::withTrashed()->find($id);
//                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
//
//                if(in_array($client_id,['-1','0',-1,0]))
//                {
//                    $project = DK_Common__Project::find($item->project_id);
//                    if($project->client_id != 0)
//                    {
//                        $delivered_client_id = $project->client_id;
//                    }
//                    else $delivered_client_id = 0;
//                }
//                else
//                {
//                    $delivered_client_id = $client_id;
//                }
//
//                $is_new = 1;
//                if($is_new == 1)
//                {
//                    $client = DK_Common__Client::find($delivered_client_id);
//                    $is_automatic_dispatching = $client->is_automatic_dispatching;
//                    if($is_automatic_dispatching == 1)
//                    {
//
//                        $staff_list = DK_Common__Client_User::select('id','client_id','is_take_order','is_take_order_date','is_take_order_datetime')
//                            ->where('client_id',$delivered_client_id)
//                            ->where('is_take_order',1)
//                            ->where('is_take_order_date',date('Y-m-d'))
//                            ->orderBy('is_take_order_datetime','asc')
//                            ->get();
//                        $staff_list = $staff_list->values(); // 重置索引确保从0开始
//                        $staffCount = $staff_list->count();
//                        if($staffCount > 0)
//                        {
//                            // 使用原子锁避免并发冲突
//                            $lock = Cache::lock("client:{$delivered_client_id}:assign_lock", 10);
//                            if (!$lock->get())
//                            {
//                                dd(1);
//                            }
//                            else
//                                {
//                                    // 尝试获取锁，最多等待5秒
//                                    $lock->block(5); // 这里会阻塞直到获取锁或超时
//
//                                    // 从缓存获取上次位置（不存在则初始化为0）
//                                    $lastIndex = Cache::get("client:{$delivered_client_id}:last_staff_index", 0);
//                                    $currentIndex = $lastIndex % $staffCount;
//                                    $newIndex = $currentIndex;
//
//                                    $staff = $staff_list[$currentIndex];
//                                    $pivot_delivery->client_staff_id = $staff->id;
//                                    $pivot_delivery->save();
//
//                                    // 计算下一个索引
//                                    $currentIndex = ($currentIndex + 1) % $staffCount;
//                                    $newIndex = $currentIndex; // 记录最后的下一个位置
//
//                                    // 将新位置写入缓存（有效期10小时）
//                                    Cache::put(
//                                        "client:{$delivered_client_id}:last_staff_index",
//                                        $newIndex,
//                                        now()->addHours(10)
//                                    );
//
//                                    optional($lock)->release(); // 确保无论如何都释放锁
//
//                            }
//
//                        }
//                    }
//                }
//            }
//
//            DB::commit();
//            return response_success([]);
//        }
//        catch (Exception $e)
//        {
//            DB::rollback();
////            dd(2);
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//            $msg = '操作失败，请重试！';
//            $msg = $e->getMessage();
////                        exit($e->getMessage());
//            return response_fail([],$msg);
//        }
//        finally
//        {
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//        }


    }





    // 【工单】返回-列表-数据
    public function o1__order_exception__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

//        $query = DK_Common__Order::withTrashed()->select('dk_common__order.*');
        $query = DK_Common__Order__Exception::select('*');


        if(!empty($post_data['id'])) $query->where('id', $post_data['id']);

        if(!empty($post_data['client_name'])) $query->where('client_name', $post_data['client_name']);
        if(!empty($post_data['client_phone'])) $query->where('client_phone', $post_data['client_phone']);

        // 发布日期
        if(!empty($post_data['assign'])) $query->where('published_date', $post_data['assign']);
        if(!empty($post_data['assign_start']) && !empty($post_data['assign_ended']))
        {
            $query->whereDate('published_date', '>=', $post_data['assign_start']);
            $query->whereDate('published_date', '<=', $post_data['assign_ended']);
        }
        else if(!empty($post_data['assign_start']))
        {
            $query->where('published_date', $post_data['assign_start']);
        }
        else if(!empty($post_data['assign_ended']))
        {
            $query->where('published_date', $post_data['assign_ended']);
        }



        // 标签类型 []
        if(isset($post_data['exception_type']))
        {
            $exception_type = strval($post_data['exception_type']);
            if(!in_array($exception_type,['-1']))
            {
                $query->where('exception_type', $exception_type);
            }
        }




        $total = $query->count();
//        dd($total);

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 10;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy('id', "desc");

        if($limit == -1) $list = $query->skip($skip)->take(200)->get();
        else $list = $query->skip($skip)->take($limit)->get();

        $list->load([
            'creator'=>function($query) { $query->select('id','name'); },
//            'owner'=>function($query) { $query->select('id','name'); },
            'creator_team_er'=>function($query) { $query->select('id','name'); },
            'creator_team_group_er'=>function($query) { $query->select('id','name'); },
        ]);



        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id,'FNJ2026');

            if($v->creator_id == $me->id)
            {
                $list[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $list[$k]->is_me = 0;
                $v->is_me = 0;
            }

            if(in_array($me->staff_category,[0,1,9]))
            {
            }
            else if(in_array($me->staff_category,[51]))
            {
//                $time = time();
//                if(($v->published_at > 0) && (($time - $v->published_at) > 86400))
                if( ($v->published_at > 0) && ($v->published_at < strtotime("yesterday")) )
                {
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }
            else if(in_array($me->staff_category,[41]))
            {
//                $time = time();
//                if(!$v->is_me || (($v->published_at > 0) && (($time - $v->published_at) > 86400)))
                if($me->staff_position != 31)
                {
                    // 电话两天后不可见
//                    if(!$v->is_me || (($v->published_at > 0) && ($v->published_at < strtotime("yesterday"))))
//                    {
//                        $client_phone = $v->client_phone;
//                        if(is_numeric($client_phone))
//                        {
//                            $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
//                        }
//                    }
                    // 电话不可见
                    $client_phone = $v->client_phone;
                    $v->client_phone = substr($client_phone, 0, 3).'****'.substr($client_phone, -4);
                }
            }

            $list[$k]->rejected_reason_text = '';
            if(!empty($v->rejected_reason))
            {
                // 分割字符串并过滤空值
                $ids = array_filter(explode('-', $v->rejected_reason));

                $reasons = config('dk.common-config.rejected_reason');

                // 使用集合映射并过滤无效ID
                $result = collect($ids)
                    ->map(function ($id) use ($reasons) {
                        return $reasons[$id] ?? null;
                    })
                    ->filter()  // 移除null值
                    ->implode('；');

                $list[$k]->rejected_reason_text = $result . '；';
            }

        }
//        dd($list->toArray());




        return datatable_response($list, $draw, $total);
    }

    // 【导出】工单
    public function o1__order_exception__export($post_data)
    {
//        dd($post_data);
        $this->get_me();
        $me = $this->me;

        $time = time();
        $date = date('Y-m-d');

        if(!in_array($me->staff_category,[0,1,9,71])) return view($this->view_blade_403);

        if(in_array($me->staff_category,[41,51]))
        {
            $team_id = $me->team_id;
        }
        else $team_id = 0;

        $time = time();

        $record_operate_type = 1;
        $record_column_type = null;
        $record_before = '';
        $record_after = '';

        $assign_start  = isset($post_data['assign_start']) ? $post_data['assign_start'] : null;
        $assign_ended  = isset($post_data['assign_ended']) ? $post_data['assign_ended'] : null;



        // 工单
        $query = DK_Common__Order__Exception::select('client_phone')
            ->when($team_id, function ($query) use ($team_id) {
                return $query->where('team_id', $team_id);
            });


        if(!empty($post_data['assign_start']) && !empty($post_data['assign_ended']))
        {
            $query->whereDate('created_date', '>=', $post_data['assign_start']);
            $query->whereDate('created_date', '<=', $post_data['assign_ended']);
            $time_title = '【'.$post_data['assign_start'].' - '.$post_data['assign_ended'].'】';
        }
        else if(!empty($post_data['assign_start']))
        {
            $query->where('created_date', $post_data['assign_start']);
            $time_title = '【'.$post_data['assign_start'].'】';
        }
        else if(!empty($post_data['assign_ended']))
        {
            $query->where('created_date', $post_data['assign_ended']);
            $time_title = '【'.$post_data['assign_ended'].'】';
        }
        else
        {
            $time_title = '';
        }


        // 标签类型 []
        $tag_title = '';
        if(isset($post_data['exception_type']))
        {
            $exception_type = strval($post_data['exception_type']);
            if(!in_array($exception_type,['-1']))
            {
                $query->where('exception_type', $exception_type);
                $tag_title = '【'.$exception_type.'】';
            }
            else
            {
                $tag_title = '【全部】';
            }
        }


        $data = $query->orderBy('id','desc')->get();
//        $data = $data->toArray();





//        $record = new DK_Common__Record__by_Operation;
//
//        $record_data["ip"] = Get_IP();
//        $record_data["record_object"] = 21;
//        $record_data["record_category"] = 11;
//        $record_data["record_type"] = 1;
//        $record_data["creator_id"] = $me->id;
//        $record_data["operate_object"] = 71;
//        $record_data["operate_category"] = 109;
//        $record_data["operate_type"] = $record_operate_type;
//        $record_data["column_type"] = $record_column_type;
//        $record_data["before"] = $record_before;
//        $record_data["after"] = $record_after;
//        if($project_id)
//        {
//            $record_data["item_id"] = $project_id;
//            $record_data["title"] = $record_data_title;
//        }
//
//        $record->fill($record_data)->save();




        $title = '【标签】'.date('Ymd.His').$time_title.$tag_title;

        $upload_path = <<<EOF
resource/dk/admin/telephone/$date/
EOF;
        $url_path = env('DOMAIN_CDN').'/dk/admin/telephone/'.$date.'/';

        $storage_path = storage_path($upload_path);
        if (!is_dir($storage_path))
        {
            mkdir($storage_path, 0766, true);
        }
        $filename = $title;
        $extension = '.txt';

        $file_name = $filename.$extension;
        $file_url = $url_path.$file_name;
        $file_path = $storage_path.$file_name;

        // 打开文件准备写入
        $file = fopen($file_path, 'w');

        // 遍历电话号码数组，逐行写入文件
        foreach ($data as $phoneNumber)
        {
            fwrite($file, $phoneNumber->client_phone . PHP_EOL);
        }

        // 关闭文件
        fclose($file);


        return response()->download($file_path);

    }



    // 【工单】外呼系统呼叫记录
    public function o1__order__item_call_recording__get__by_api($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-call-recording--get--by-api') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【内容】不存在，刷新页面重试！");
        $staff_id = $item->creator_id;

        $staff = DK_Common__Staff::withTrashed()->find($staff_id);
        if(!$staff) return response_error([],"该【员工】不存在，刷新页面重试！");
        $team_id = $staff->team_id;
        $agent[] = $staff->api_staffNo;

        $team = DK_Common__Team::withTrashed()->find($team_id);
        if(!$team) return response_error([],"所属【团队】不存在，刷新页面重试！");


        if($item->order_category == 1)
        {
            $serverFrom_name = $team->serverFrom_name;
            $API_Customer_Password = $team->api_customer_password;
            $API_Customer_Account = $team->api_customer_account;
            $API_customerUserName = $team->api_customer_name;
        }
        else if($item->order_category == 11)
        {
            $serverFrom_name = $team->serverFrom_name_2;
            $API_Customer_Password = $team->api_customer_password_2;
            $API_Customer_Account = $team->api_customer_account_2;
            $API_customerUserName = $team->api_customer_name_2;
        }
        else
        {
            $serverFrom_name = $team->serverFrom_name;
            $API_Customer_Password = $team->api_customer_password;
            $API_Customer_Account = $team->api_customer_account;
            $API_customerUserName = $team->api_customer_name;
        }


        $timestamp = time();
        $seq = $timestamp;
        $digest = md5($API_Customer_Account.'@'.$timestamp.'@'.$seq.'@'.$API_Customer_Password);
//        dd($API_Customer_Account.'--'.$seq.'--'.$digest);

        $request_data['authentication']['customer'] = $API_Customer_Account;
        $request_data['authentication']['timestamp'] = strval($timestamp);
        $request_data['authentication']['seq'] = strval($seq);
        $request_data['authentication']['digest'] = $digest;

        $request_data['request']['seq'] = '';
        $request_data['request']['userData'] = '';
//        $request_data['request']['agent'] = $agent;
        $request_data['request']['callee'] = $item->client_phone;
        $request_data['request']['startTime'] = $item->published_date.' 00:00:00';
        $request_data['request']['endTime'] = $item->published_date.' 23:59:59';
//dd($request_data);

        if($serverFrom_name == "FNJ")
        {
            $server = "http://feiniji.cn";
            $url = "http://feiniji.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "fnj-call-01")
        {
//            $server = "http://47.116.66.111/recordFile/listen?key=";
//            $url = "http://47.116.66.111/openapi/V2.0.6/getCdrList";
            $server = "http://call01.fnjcall.cn/recordFile/listen?key=";
            $url = "http://call01.fnjcall.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "fnj-call-02")
        {
//            $server = "http://47.116.33.6/recordFile/listen?key=";
//            $url = "http://47.116.33.6/openapi/V2.0.6/getCdrList";
            $server = "http://call02.fnjcall.cn/recordFile/listen?key=";
            $url = "http://call02.fnjcall.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-01")
        {
            $server = "http://call01.zlyx.jjccyun.cn";
            $url = "http://call01.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-02")
        {
//            $server = "http://call02.zlyx.jjccyun.cn";
//            $url = "http://call02.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
            $server = "http://fnjvce02.zlexin.cn";
            $url = "http://fnjvce02.zlexin.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-03")
        {
            $server = "http://call03.zlyx.jjccyun.cn";
            $url = "http://call03.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-04")
        {
            $server = "http://call04.zlyx.jjccyun.cn";
            $url = "http://call04.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-04")
        {
            $server = "http://call04.zlyx.jjccyun.cn";
            $url = "http://call04.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "sys-21")
        {
            $server = "http://okcc8.zytchina.net";
            $url = "http://okcc8.zytchina.net/openapi/V2.0.6/getCdrList";
        }
        else
        {
            return response_error([],"请先配置API！");
        }


        $request_data = json_encode($request_data);
//        dd($request_data);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true); // post数据
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_data); // post的变量
        $request_result = curl_exec($ch);
//        dd($url);
//        dd($request_data);


        if(curl_errno($ch))
        {
            curl_close($ch);
            return response_error([],"请求失败c！");
        }
        else
        {
            curl_close($ch);

            $result = json_decode($request_result);
//            dd($result);
            if($result->result->error == "0")
            {
                if($result->data)
                {
                    $file = [];
                    $response = $result->data->response;
                    if($response->total > 0)
                    {
                        $success_count = 0;
                        foreach ($response->cdr as $k => $v)
                        {
                            if($v->serviceType == 4) $success_count += 1;
                        }

                        if($success_count > 0)
                        {
                            foreach ($response->cdr as $k => $v)
                            {
                                if(!empty($v->filename)) $file[] = $server.$v->filename;
                            }
                        }
                        else return response_error([],'没有有效通话记录，非自动点拨通话！');

                        if(count($file) > 0)
                        {
                            if(count($file) == 1)
                            {
//                                $item->recording_address = $file[0];
                                $item->recording_address_list = json_encode($file);
                            }
                            else
                            {
                                $item->recording_address_list = json_encode($file);
                            }
                            // 启动数据库事务
                            DB::beginTransaction();
                            try
                            {
                                $bool_1 = $item->save();
                                if(!$bool_1) throw new Exception("DK_Common__Order--update--fail");

                                DB::commit();
                                return response_success(['data'=>$item]);
                            }
                            catch (Exception $e)
                            {
                                DB::rollback();
                                $msg = '操作失败，请重试！';
                                $msg = $e->getMessage();
//                                exit($e->getMessage());
                                return response_fail([],$msg);
                            }
                        }
                        return response_error([],'没有有效通话记录b！');
                    }
                    return response_error([],'没有有效通话记录a！');
                }
                else
                {
                    return response_error([],'未找到通话记录！');
                }
            }
            else
            {
                return response_error([],$result->result->msg);
            }
        }


    }




    // 【工单】AI审核
    public function o1__order__item_inspecting__by_ai__save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $microtime_start = microtime(true);

        $operate = $post_data["operate"];
        if($operate != 'order--item-inspecting--by-ai') return response_error([],"参数[operate]有误！");
        $item_id = $post_data["item_id"];
        if(intval($item_id) !== 0 && !$item_id) return response_error([],"参数[ID]有误！");


        $ai_model = config('dk.common-config.ai_model_text');
        $ai_prompt = config('dk.common-config.ai_prompt_text');
        $ai_system_prompt = config('dk.common-config.ai_system_prompt_text');

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,51,61,71]))
        {
            return response_error([],"你没有操作权限！");
        }


//        $item = DK_Common__Order::withTrashed()->find($item_id);
        $item = DK_Common__Order::find($item_id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");


        $project = DK_Common__Project::find($item->project_id);
        if($project)
        {
            $ai_model = !empty($project->ai_model) ? $project->ai_model : $ai_model;
            $ai_prompt = !empty($project->ai_prompt) ? $project->ai_prompt : $ai_prompt;
            $ai_system_prompt = !empty($project->ai_system_prompt) ? $project->ai_system_prompt : $ai_system_prompt;
//            $ai_prompt = !empty($project->ai_prompt) ? ($project->ai_prompt.$ai_prompt) : $ai_prompt;
        }
        else return response_error([],"该工单的【项目】不存在，刷新页面重试！");

        $voice_record_url = '';
        $recording_address_list = $item->recording_address_list;
        if(!empty($recording_address_list))
        {
            $recording_address_list = json_decode($recording_address_list);
            if(count($recording_address_list) > 0) $voice_record_url = $recording_address_list[0];
//            dd($voice_record_url);
            if(!empty($voice_record_url))
            {
            }
            else
            {
                return response_error([],"该工单的【录音】不存在，刷新页面重试！");
            }
        }
        else
        {
            $staff_id = $item->creator_id;

            $staff = DK_Common__Staff::withTrashed()->find($staff_id);
            if(!$staff) return response_error([],"该【员工】不存在，刷新页面重试！");
            $team_id = $staff->team_id;
            $agent[] = $staff->api_staffNo;

            $team = DK_Common__Team::withTrashed()->find($team_id);
            if(!$team) return response_error([],"所属【团队】不存在，刷新页面重试！");


            if($item->order_category == 1)
            {
                $serverFrom_name = $team->serverFrom_name;
                $API_Customer_Password = $team->api_customer_password;
                $API_Customer_Account = $team->api_customer_account;
                $API_customerUserName = $team->api_customer_name;
            }
            else if($item->order_category == 11)
            {
                $serverFrom_name = $team->serverFrom_name_2;
                $API_Customer_Password = $team->api_customer_password_2;
                $API_Customer_Account = $team->api_customer_account_2;
                $API_customerUserName = $team->api_customer_name_2;
            }
            else
            {
                $serverFrom_name = $team->serverFrom_name;
                $API_Customer_Password = $team->api_customer_password;
                $API_Customer_Account = $team->api_customer_account;
                $API_customerUserName = $team->api_customer_name;
            }

            $get_recording_data = [];
            $get_recording_data['serverFrom_name'] = $serverFrom_name;
            $get_recording_data['api_customer_password'] = $API_Customer_Password;
            $get_recording_data['api_customer_account'] = $API_Customer_Account;
            $get_recording_data['api_customer_name'] = $API_customerUserName;
            $get_recording_data['client_phone'] = $item->client_phone;
            $get_recording_data['published_date'] = $item->published_date;

//            $response = $this->o1__public__api__get_call_recording__from__by($get_recording_data);
            $response = $this->commonRepository->o1__api__get_call_recording__from__OKCC($get_recording_data);
//            dd($response);
            if($response['error'] == 0)
            {
                $item->recording_address_list = $response['recording_address_list'];
                $bool = $item->save();
                $recording_address_list = json_decode($response['recording_address_list']);
                if(count($recording_address_list) > 0)
                {
                    $voice_record_url = $recording_address_list[0];
                }

            }
            else if($response['error'] == 1)
            {
                return response_error([],$response['result']);

            }
            else
            {
//                return response_error([],"录音文件地址获取失败！");
                return response_error([],json_encode($response));
            }

        }


        if(!empty($voice_record_url))
        {
            $ch = curl_init($voice_record_url);
            curl_setopt($ch, CURLOPT_NOBODY, true); // 只获取头部信息，不下载body内容
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_exec($ch);
            $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($responseCode == 200)
            {
            }
            else
            {
                $myUrl = parse_url($voice_record_url);
                $protocol = isset($myUrl['scheme']) ? $myUrl['scheme'] . ':' : '';
                $hostname = isset($myUrl['host']) ? $myUrl['host'] : '';
                $port = isset($myUrl['port']) ? ':' . $myUrl['port'] : '';
                $path = isset($myUrl['path']) ? $myUrl['path'] : '';

                $url = '';
                if($hostname == 'call01.zlyx.jjccyun.cn')
                {
                    $url = 'http://8.142.7.121:9091/res/rs1/recordFile/listen?file=' . $path;
                }
                else if($hostname == 'call02.zlyx.jjccyun.cn')
                {
                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                }
                else if($hostname == 'fnjvce02.zlexin.cn')
                {
                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                }
                else
                {
//                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                    $url = $voice_record_url;
                }

                $ch = curl_init($url); // 初始化cURL会话
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // 设置选项，返回响应内容而不是输出到页面上
                curl_setopt($ch, CURLOPT_HEADER, 0); // 不需要头部信息，设置为0
                $response = curl_exec($ch); // 执行cURL请求并获取响应结果
                if(curl_errno($ch)) { // 检查是否有错误发生
//                    echo 'Error:' . curl_error($ch);
                } else {
//                    echo $response; // 输出响应内容
                }
                curl_close($ch); // 关闭cURL会话


                sleep(1); // 暂停1秒


                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_NOBODY, true); // 只获取头部信息，不下载body内容
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_exec($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($responseCode == 200)
                {
                }
                else
                {
                    return response_error([],"录音文件不存在！");
                }
            }
        }
        else
        {
            return response_error([],"录音文件地址不存在！");
        }


//        if(in_array($me->staff_category,[51,61]) && $item->published_at < strtotime("yesterday"))
//        {
//            return response_error([],"超过审核时效，请联系运营部！");
//        }


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


//        $record_data["ip"] = Get_IP();
//        $record_data["record_object"] = 1;
//        $record_data["record_category"] = 1;
//        $record_data["record_type"] = 1;
//        $record_data["creator_id"] = $me->id;
//        $record_data["creator_company_id"] = $me->company_id;
//        $record_data["creator_department_id"] = $me->department_id;
//        $record_data["creator_team_id"] = $me->team_id;
//        $record_data["order_id"] = $id;
//        $record_data["operate_object"] = 1;
//        $record_data["operate_category"] = 41;
//        $record_data["operate_type"] = 51;
//        $record_data["description"] = $inspected_description;


//        $record_content = [];


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = 'AI审核';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '审核时间';
            $record_row['field'] = 'inspected_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }


        $record_data["content"] = json_encode($record_content);



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $ai_inspected = new DK_Common__Order__AI_Inspected__Record;

            $ai_data['created_date'] = $date;
            $ai_data['ai_platform'] = 'ali';
//            $ai_data['ai_model'] = $ai_model;
            $ai_data['ai_model'] = 'qwen3.8-omni-flash';
            $ai_data['ai_system_prompt'] = $ai_system_prompt;
            $ai_data['ai_prompt'] = $ai_prompt;
            $ai_data['order_id'] = $item_id;

            $bool_ai = $ai_inspected->fill($ai_data)->save();
            if(!$bool_ai) throw new Exception("DK_Common__Order--update--fail");
            else
            {
                $ai_inspecting_post_date['platform'] = $ai_data['ai_platform'];
//                $ai_inspecting_post_date['model'] = $ai_data['ai_model'];
//                $ai_inspecting_post_date['model'] = $ai_data['ai_model'];
                $ai_inspecting_post_date['model'] = 'qwen3.8-omni-flash';
                $ai_inspecting_post_date['system_prompt'] = $ai_data['ai_system_prompt'];
                $ai_inspecting_post_date['prompt'] = $ai_data['ai_prompt'];
                $ai_inspecting_post_date['voice_record'] = $voice_record_url;
                $ai_inspecting_post_date['voice_record_list'] = $recording_address_list;

                $microtime_ai = microtime(true);
//                $ai_inspecting_response = $this->o1__public__api__ai_inspecting__from__ali($ai_inspecting_post_date);
//                $ai_inspecting_response = $this->commonRepository->o1__api__ai_inspecting__from__ali($ai_inspecting_post_date);
                $ai_inspecting_response = $this->commonRepository->o1__api__ai_inspecting__by__ali__qwen38_omni_flash($ai_inspecting_post_date);
                $microtime_ended = microtime(true);

                $ai_inspected->item_status = 9;
                $ai_inspected->ai_used_time = $microtime_ended - $microtime_ai;
                $ai_inspected->program_used_time = $microtime_ended - $microtime_start;
                $ai_inspected->result = $ai_inspecting_response;
                $bool_ai_2 = $ai_inspected->save();
                if(!$bool_ai_2) throw new Exception("DK_Common__Order__AI_Inspected__Record--update--fail");

//                $record = new DK_Common__Order__Operation_Record;
//
//                $bool_1 = $record->fill($record_data)->save();
//                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            $item->ai_inspected_status = 9;
            $item->save();

            DB::commit();

            return response_success([],"审核完成!");
        }
        catch (Exception $e)
        {
//            DB::rollback();
            DB::commit();
//            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            $ai_inspected->item_status = 99;
            $ai_inspected->description = $msg;
            $ai_inspected->save();
            return response_fail([],$msg);
        }
    }
    // 【工单】AI审核
    public function o1__order__bulk_inspecting__by_ai__save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
//            'project_id.required' => 'project_id.required.',
//            'client_id.required' => 'client_id.required.',
//            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
//            'project_id' => 'required',
//            'client_id' => 'required',
//            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'bulk-inspecting--by-ai') return response_error([],"参数[operate]有误！");
        $model = $post_data["model"];
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $sorted = collect($ids_array)->sort();


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $count = 0;
            $msg = '';
            $ids = [];
            $job_ids = [];

            foreach($sorted as $key => $id)
            {
//                $item = DK_Common__Order::withTrashed()->find($id);
                $item = DK_Common__Order::find($id);
                if($item)
                {
                    $item->ai_inspected_status = 1;
                    $item->save();
                }
                else
                {
                    return response_error([],"该内容不存在，刷新页面重试！");
                }

                $ai_inspected = new DK_Common__Order__AI_Inspected__Record;
                $ai_data['created_date'] = $date;
                $ai_data['item_status'] = 1;
                $ai_data['order_id'] = $id;

                $bool_ai = $ai_inspected->fill($ai_data)->save();
                if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Inspected__Record--update--fail");

                $count += 1;
                $ids[] = $id;
                $job_ids[] = $ai_inspected->id;
            }

            DB::commit();

            foreach($job_ids as $key => $id)
            {
                if($model == 'qwen3.5')
                {
                    DK_AI_Inspect_Job::dispatch($id);
                }
                else if($model == 'qwen3.8')
                {
                    DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash::dispatch($id);
                }
                else
                {
                    DK_AI_Inspect_Job__by__ali__Qwen38_Omni_Flash::dispatch($id);
                }
            }

            return response_success(['ids'=>$ids],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }


    // 【工单】AI审核
    public function o1__order__item_converting__by_ai__save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $microtime_start = microtime(true);

        $operate = $post_data["operate"];
        if($operate != 'order--item-converting--by-ai') return response_error([],"参数[operate]有误！");
        $item_id = $post_data["item_id"];
        if(intval($item_id) !== 0 && !$item_id) return response_error([],"参数[ID]有误！");


        $ai_platform = config('dk.common-config.ai_platform__for___converting');
        $ai_model = config('dk.common-config.ai_model__for___converting');

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,51,61,71]))
        {
            return response_error([],"你没有操作权限！");
        }


//        $item = DK_Common__Order::withTrashed()->find($item_id);
        $item = DK_Common__Order::find($item_id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");


        $project = DK_Common__Project::find($item->project_id);
        if($project)
        {
            $ai_model = !empty($project->ai_model) ? $project->ai_model : $ai_model;
        }
        else return response_error([],"该工单的【项目】不存在，刷新页面重试！");

        $voice_record_url = '';
        $recording_address_list = $item->recording_address_list;
        if(!empty($recording_address_list))
        {
            $recording_address_list = json_decode($recording_address_list);
            if(count($recording_address_list) > 0) $voice_record_url = $recording_address_list[0];
//            dd($voice_record_url);
            if(!empty($voice_record_url))
            {
            }
            else
            {
                return response_error([],"该工单的【录音】不存在，刷新页面重试！");
            }
        }
        else
        {
            $staff_id = $item->creator_id;

            $staff = DK_Common__Staff::withTrashed()->find($staff_id);
            if(!$staff) return response_error([],"该【员工】不存在，刷新页面重试！");
            $team_id = $staff->team_id;
            $agent[] = $staff->api_staffNo;

            $team = DK_Common__Team::withTrashed()->find($team_id);
            if(!$team) return response_error([],"所属【团队】不存在，刷新页面重试！");


            if($item->order_category == 1)
            {
                $serverFrom_name = $team->serverFrom_name;
                $API_Customer_Password = $team->api_customer_password;
                $API_Customer_Account = $team->api_customer_account;
                $API_customerUserName = $team->api_customer_name;
            }
            else if($item->order_category == 11)
            {
                $serverFrom_name = $team->serverFrom_name_2;
                $API_Customer_Password = $team->api_customer_password_2;
                $API_Customer_Account = $team->api_customer_account_2;
                $API_customerUserName = $team->api_customer_name_2;
            }
            else
            {
                $serverFrom_name = $team->serverFrom_name;
                $API_Customer_Password = $team->api_customer_password;
                $API_Customer_Account = $team->api_customer_account;
                $API_customerUserName = $team->api_customer_name;
            }

            $get_recording_data = [];
            $get_recording_data['serverFrom_name'] = $serverFrom_name;
            $get_recording_data['api_customer_password'] = $API_Customer_Password;
            $get_recording_data['api_customer_account'] = $API_Customer_Account;
            $get_recording_data['api_customer_name'] = $API_customerUserName;
            $get_recording_data['client_phone'] = $item->client_phone;
            $get_recording_data['published_date'] = $item->published_date;

//            $response = $this->o1__public__api__get_call_recording__from__by($get_recording_data);
            $response = $this->commonRepository->o1__api__get_call_recording__from__OKCC($get_recording_data);
//            dd($response);
            if($response['error'] == 0)
            {
                $item->recording_address_list = $response['recording_address_list'];
                $bool = $item->save();
                $recording_address_list = json_decode($response['recording_address_list']);
                if(count($recording_address_list) > 0)
                {
                    $voice_record_url = $recording_address_list[0];
                }

            }
            else if($response['error'] == 1)
            {
                return response_error([],$response['result']);

            }
            else
            {
//                return response_error([],"录音文件地址获取失败！");
                return response_error([],json_encode($response));
            }

        }


        if(!empty($voice_record_url))
        {
            $ch = curl_init($voice_record_url);
            curl_setopt($ch, CURLOPT_NOBODY, true); // 只获取头部信息，不下载body内容
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_exec($ch);
            $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($responseCode == 200)
            {
            }
            else
            {
                $myUrl = parse_url($voice_record_url);
                $protocol = isset($myUrl['scheme']) ? $myUrl['scheme'] . ':' : '';
                $hostname = isset($myUrl['host']) ? $myUrl['host'] : '';
                $port = isset($myUrl['port']) ? ':' . $myUrl['port'] : '';
                $path = isset($myUrl['path']) ? $myUrl['path'] : '';

                $url = '';
                if($hostname == 'call01.zlyx.jjccyun.cn')
                {
                    $url = 'http://8.142.7.121:9091/res/rs1/recordFile/listen?file=' . $path;
                }
                else if($hostname == 'call02.zlyx.jjccyun.cn')
                {
                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                }
                else if($hostname == 'fnjvce02.zlexin.cn')
                {
                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                }
                else
                {
//                    $url = $protocol . '//' . $hostname . $port . '/recordFile/listen?file=' . $path;
                    $url = $voice_record_url;
                }

                $ch = curl_init($url); // 初始化cURL会话
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // 设置选项，返回响应内容而不是输出到页面上
                curl_setopt($ch, CURLOPT_HEADER, 0); // 不需要头部信息，设置为0
                $response = curl_exec($ch); // 执行cURL请求并获取响应结果
                if(curl_errno($ch)) { // 检查是否有错误发生
//                    echo 'Error:' . curl_error($ch);
                } else {
//                    echo $response; // 输出响应内容
                }
                curl_close($ch); // 关闭cURL会话


                sleep(1); // 暂停1秒


                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_NOBODY, true); // 只获取头部信息，不下载body内容
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_exec($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($responseCode == 200)
                {
                }
                else
                {
                    return response_error([],"录音文件不存在！");
                }
            }
        }
        else
        {
            return response_error([],"录音文件地址不存在！");
        }


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');


        if(true)
        {
            $record_row = [];
            $record_row['title'] = '员工操作';
            $record_row['field'] = 'item_operation';
            $record_row['before'] = '';
            $record_row['after'] = 'AI录音转文字';
            $record_content[] = $record_row;
        }
        if(true)
        {
            $record_row = [];
            $record_row['title'] = '审核时间';
            $record_row['field'] = 'inspected_time';
            $record_row['before'] = '';
            $record_row['after'] = $datetime;
            $record_content[] = $record_row;
        }


        $record_data["content"] = json_encode($record_content);



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $ai_converted = new DK_Common__Order__AI_Converted__Record;
            $ai_data['ai_platform'] = $ai_platform;
            $ai_data['ai_model'] = $ai_model;
            $ai_data['order_id'] = $item_id;

            $bool_ai = $ai_converted->fill($ai_data)->save();
            if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Converted__Record--update--fail");
            else
            {
                $ai_inspecting_post_date['platform'] = $ai_data['ai_platform'];
                $ai_inspecting_post_date['model'] = $ai_data['ai_model'];
                $ai_inspecting_post_date['voice_record'] = $voice_record_url;
                $ai_inspecting_post_date['voice_record_list'] = $recording_address_list;

                $microtime_ai = microtime(true);
//                $ai_inspecting_response = $this->o1__public__api__ai_inspecting__from__ali($ai_inspecting_post_date);
                $ai_inspecting_response = $this->commonRepository->o1__api__ai_converting__from__ali($ai_inspecting_post_date);
                $microtime_ended = microtime(true);

                $ai_converted->record_category = 1;
                $ai_converted->item_status = 9;
                $ai_converted->ai_used_time = $microtime_ended - $microtime_ai;
                $ai_converted->program_used_time = $microtime_ended - $microtime_start;
                $ai_converted->result = $ai_inspecting_response;
                $bool_ai_2 = $ai_converted->save();
                if(!$bool_ai_2) throw new Exception("DK_Common__Order__AI_Converted__Record--update--fail");



//                $record = new DK_Common__Order__Operation_Record;
//
//                $bool_1 = $record->fill($record_data)->save();
//                if(!$bool_1) throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
            }

            $item->ai_inspected_status = 9;
            $item->save();

            DB::commit();

        }
        catch (Exception $e)
        {
//            DB::rollback();
            DB::commit();
//            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            $ai_converted->item_status = 99;
            $ai_converted->description = $msg;
            $ai_converted->save();
            return response_fail([],$msg);
        }

        $response_decode = json_decode($ai_inspecting_response,true);
//        dd($response_decode);
        if(!empty($response_decode['output']['task_id']))
        {
            sleep(3); // 暂停1秒
            // 设置请求头
            $apiKey = env('DASHSCOPE_API_KEY');
            $headers = [
                'Authorization: Bearer ' . $apiKey
            ];
            $url = 'https://dashscope.aliyuncs.com/api/v1/tasks/'.$response_decode['output']['task_id'];

                // 初始化cURL会话
            $ch = curl_init();
            // 设置cURL选项
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            // 执行cURL会话
            $response_json = curl_exec($ch);
            $response = json_decode($response_json,true);

            $SUCCEEDED = false;
            if($response['output']['task_status'] == "SUCCEEDED")
            {

                $SUCCEEDED = true;
            }
            else
            {
                sleep(2); // 暂停1秒
                $response_json = curl_exec($ch);
                $response = json_decode($response_json,true);
                if($response['output']['task_status'] == "SUCCEEDED")
                {
                    $SUCCEEDED = true;
                }
            }

            if($SUCCEEDED)
            {
                $ai_converted->result = $response_json;
                $bool_ai_3 = $ai_converted->save();

                $task_results = $response['output']['results'];
                $transcription_text = '';
                $transcription_text_array = [];
                $transcription_content = [];

                foreach($task_results as $v)
                {
                    $url = $v['transcription_url'];
                    $transcript_json = file_get_contents($url);
                    $transcription_content[] = $transcript_json;
                    $transcript_json_decode = json_decode($transcript_json,true);
                    $transcript_array = $transcript_json_decode['transcripts'];
                    foreach($transcript_array as $k => $val)
                    {
                        $sentences_list = $val['sentences'];
                        foreach($sentences_list as $key => $value)
                        {
//                            if($k == 1)
//                            {
//                                $transcription_text_array[(int)$value['sentence_id']] = '[客服] '.$value['text'];
//                            }
//                            else
//                            {
//                                $transcription_text_array[(int)$value['sentence_id']] = '【潜在客户】'.$value['text'];
//                            }

                            if($value['speaker_id'] == 0)
                            {
                                $transcription_text_array[(int)$value['sentence_id']] = '【AA】'.$value['text'];
                            }
                            else
                            {
                                $transcription_text_array[(int)$value['sentence_id']] = '【--】'.$value['text'];
                            }
                        }
                    }
                }
//                    dd($transcription_text_array);

                if(count($transcription_text_array) > 0)
                {
                    ksort($transcription_text_array);
                    foreach($transcription_text_array as $k => $v)
                    {
                        $transcription_text .= $v. "\n";
                    }
                }
                $item->content = $transcription_text;
                $item->save();


                $ai_converted->item_status = 9;
                $ai_converted->content = $transcription_text;
                $ai_converted->result2 = json_encode($transcription_content);
                $ai_converted->save();

            }
            else
            {
                $ai_converted->item_status = 19;
                $ai_converted->description = '任务未完成，稍后获取结果！';
                $ai_converted->save();
            }
            // 检查是否有错误发生
            if (curl_errno($ch))
            {
//                echo 'Curl error: ' . curl_error($ch);
                $ai_converted->description = 'Curl error: ' . curl_error($ch);
                $ai_converted->save();
            }
            // 关闭cURL资源
            curl_close($ch);
        }
        else
        {
            $ai_converted->item_status = 99;
            $ai_converted->description = 'task_id不存在！';
            $ai_converted->save();
        }


        return response_success([],"审核完成!");

    }
    // 【工单】AI审核
    public function o1__order__bulk_converting__by_ai__save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
//            'project_id.required' => 'project_id.required.',
//            'client_id.required' => 'client_id.required.',
//            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
//            'project_id' => 'required',
//            'client_id' => 'required',
//            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'bulk-converting--by-ai') return response_error([],"参数[operate]有误！");
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->staff_category,[0,1,9,71])) return response_error([],"你没有操作权限！");


        $time = time();
        $date = date("Y-m-d");
        $datetime = date('Y-m-d H:i:s');

        $sorted = collect($ids_array)->sort();


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $count = 0;
            $msg = '';
            $ids = [];
            $job_ids = [];

            foreach($sorted as $key => $id)
            {
//                $item = DK_Common__Order::withTrashed()->find($id);
                $item = DK_Common__Order::find($id);
                if($item)
                {
                    $item->ai_inspected_status = 1;
                    $item->save();
                }
                else
                {
                    return response_error([],"该内容不存在，刷新页面重试！");
                }

                $ai_inspected = new DK_Common__Order__AI_Converted__Record;
                $ai_data['item_status'] = 1;
                $ai_data['order_id'] = $id;

                $bool_ai = $ai_inspected->fill($ai_data)->save();
                if(!$bool_ai) throw new Exception("DK_Common__Order__AI_Converted__Record--update--fail");

                $count += 1;
                $ids[] = $id;
                $job_ids[] = $ai_inspected->id;
            }

            DB::commit();

            foreach($job_ids as $key => $id)
            {
                DK_AI_Convert_Job::dispatch($id);
            }

            return response_success(['ids'=>$ids],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }
    }




    //
    public function o1__public__api__ai_inspecting__from__ali($post_data)
    {
        $model = $post_data['model'];
        $prompt = $post_data['prompt'];
        $audio = $post_data['voice_record'];

        // 设置请求的URL
        $url = 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions';
        // 若没有配置环境变量，请用阿里云百炼API Key将下行替换为：$apiKey = "sk-xxx";
        $apiKey = env('DASHSCOPE_API_KEY');
        // 设置请求头
        $headers = [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ];
        // 设置请求体
        $data = [
            // 模型列表：https://help.aliyun.com/model-studio/getting-started/models
            "model" => $model,
            "messages" => [
                [
                    "role" => "system",
                    "content" => "你是一个严格的质检员，请分析录音内容，请严格遵循JSON Schema输出。禁止使用Markdown格式，禁止包含json代码块标记，禁止换行，输出内容必须是单行的紧凑JSON字符串。不要包含任何其他解释或文字。如果信息在录音中不存在，请对应字段填null！"
                ],
                [
                    "role" => "user",
                    "content" => [
                        [
                            "type" => "input_audio",
                            "input_audio" => [
                                "data" => $audio,
                                "format" => "mp3"
                            ]
                        ],
                        [
                            "type" => "text",
                            "text" => $prompt
                        ]
                    ]
                ]
            ],
            "parameters" => [
                "response_format" => [
                    "type" => "json_object",
                    "schema" => [
                        "type" => "object",
                        "properties" => [
                            "info" => [
                                "type" => "object",
                                "properties" => [
                                    "gender" => [
                                        "type" => "string",
                                        "description" => "客户性别，例如：男士"
                                    ],
                                    "age" => [
                                        "type" => "string",
                                        "description" => "客户年龄，例如：60多岁"
                                    ]
                                ],
                                "required" => ["gender"]
                            ],
                            "location" => [
                                "type" => "object",
                                "properties" => [
                                    "city" => [
                                        "type" => "string",
                                        "description" => "客户所在城市，例如：嘉兴市"
                                    ],
                                    "district" => [
                                        "type" => "string",
                                        "description" => "客户所在行政区，例如：南湖区"
                                    ]
                                ],
                                "required" => ["city"]
                            ],
                            "dental_need" => [
                                "type" => "object",
                                "properties" => [
                                    "health" => [
                                        "type" => "string",
                                        "description" => "客户三高（健康）状态，三高是否正常"
                                    ],
                                    "tooth_count" => [
                                        "type" => "integer",
                                        "description" => "需要医疗的牙齿数量"
                                    ],
                                    "visit_willingness" => [
                                        "type" => "boolean",
                                        "description" => "客户是否接受医助后续电话回访，或者是否有上门意愿"
                                    ]
                                ],
                                "required" => ["visit_willingness"]
                            ]
                        ],
                        "required" => ["info","location", "dental_need"]
                    ]
                ]
            ],
//            "stream" => true,
//            "stream_options" => [
//                "include_usage" => true
//            ],
            "modalities" => ["text"],
            "audio" => [
                "format" => "mp3"
            ]
        ];


        // 初始化cURL会话
        $ch = curl_init();
        // 设置cURL选项
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        // 执行cURL会话
        $response = curl_exec($ch);
        // 检查是否有错误发生
        if (curl_errno($ch)) {
            echo 'Curl error: ' . curl_error($ch);
        }
        // 关闭cURL资源
        curl_close($ch);
        // 输出响应结果
        return $response;


    }


    // 【工单】外呼系统呼叫记录
    public function o1__public__api__get_call_recording__from__by($post_data)
    {

        $serverFrom_name = $post_data['serverFrom_name'];
        $API_Customer_Password = $post_data['api_customer_password'];
        $API_Customer_Account = $post_data['api_customer_account'];
        $client_phone = $post_data['client_phone'];
        $published_date = $post_data['published_date'];


        $timestamp = time();
        $seq = $timestamp;
        $digest = md5($API_Customer_Account.'@'.$timestamp.'@'.$seq.'@'.$API_Customer_Password);

        $request_data['authentication']['customer'] = $API_Customer_Account;
        $request_data['authentication']['timestamp'] = strval($timestamp);
        $request_data['authentication']['seq'] = strval($seq);
        $request_data['authentication']['digest'] = $digest;

        $request_data['request']['seq'] = '';
        $request_data['request']['userData'] = '';
//        $request_data['request']['agent'] = $agent;
        $request_data['request']['callee'] = $client_phone;
        $request_data['request']['startTime'] = $published_date.' 00:00:00';
        $request_data['request']['endTime'] = $published_date.' 23:59:59';


        if($serverFrom_name == "FNJ")
        {
            $server = "http://feiniji.cn";
            $url = "http://feiniji.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "fnj-call-01")
        {
//            $server = "http://47.116.66.111/recordFile/listen?key=";
//            $url = "http://47.116.66.111/openapi/V2.0.6/getCdrList";
            $server = "http://call01.fnjcall.cn/recordFile/listen?key=";
            $url = "http://call01.fnjcall.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "fnj-call-02")
        {
//            $server = "http://47.116.33.6/recordFile/listen?key=";
//            $url = "http://47.116.33.6/openapi/V2.0.6/getCdrList";
            $server = "http://call02.fnjcall.cn/recordFile/listen?key=";
            $url = "http://call02.fnjcall.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-01")
        {
            $server = "http://call01.zlyx.jjccyun.cn";
            $url = "http://call01.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-02")
        {
//            $server = "http://call02.zlyx.jjccyun.cn";
//            $url = "http://call02.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
            $server = "http://fnjvce02.zlexin.cn";
            $url = "http://fnjvce02.zlexin.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-03")
        {
            $server = "http://call03.zlyx.jjccyun.cn";
            $url = "http://call03.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-04")
        {
            $server = "http://call04.zlyx.jjccyun.cn";
            $url = "http://call04.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "call-04")
        {
            $server = "http://call04.zlyx.jjccyun.cn";
            $url = "http://call04.zlyx.jjccyun.cn/openapi/V2.0.6/getCdrList";
        }
        else if($serverFrom_name == "sys-21")
        {
            $server = "http://okcc8.zytchina.net";
            $url = "http://okcc8.zytchina.net/openapi/V2.0.6/getCdrList";
        }
        else
        {
            return response_error([],"请先配置API！");
        }


        $request_data = json_encode($request_data);
//        dd($request_data);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true); // post数据
        curl_setopt($ch, CURLOPT_POSTFIELDS, $request_data); // post的变量
        $request_result = curl_exec($ch);


        $return = [];
        $return['error'] = 0;
        $return['status'] = 1;
        $return['result'] = '';
        $return['recording_address_list'] = '';

        if(curl_errno($ch))
        {
            curl_close($ch);

            $return['error'] = 1;
            $return['status'] = 9;
            $return['result'] = '请求失败b！';
        }
        else
        {
            curl_close($ch);

            $result = json_decode($request_result);
            if($result->result->error == "0")
            {
                if($result->data)
                {
                    $file = [];
                    $response = $result->data->response;
                    if($response->total > 0)
                    {
                        foreach ($response->cdr as $k => $v)
                        {
                            if(!empty($v->filename)) $file[] = $server.$v->filename;
                        }

                        if(count($file) > 0)
                        {

                            $recording_address_list = json_encode($file);
                            $return['recording_address_list'] = $recording_address_list;
                        }
                        else
                        {
                            $return['error'] = 1;
                            $return['result'] = '没有有效通话记录c！';
                        }
                    }
                    else
                    {
                        $return['error'] = 1;
                        $return['result'] = '没有有效通话记录b！';
                    }
                }
                else
                {
                    $return['error'] = 1;
                    $return['result'] = '没有有效通话记录a！';
                }
            }
            else
            {
                $return['error'] = 1;
                $return['result'] = $result->result->msg;
            }
        }

        return $return;


    }









    // 【工单】获取 GET
    public function v1_operate_for_order_item_get_phone_pool_info($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'phone.required' => 'phone.required.',
            'city.required' => 'city.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'phone' => 'required',
            'city' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        $operate = $post_data["operate"];
        if($operate != 'item-get') return response_error([],"参数[operate]有误！");

        $city = $post_data["city"];
        if(!in_array($city,config('sys.data.city_pool'))) return response_error([],"城市不存在！");
        $city_pool_table = config('sys.data.city_pool_table_kv.'.$city);

        $phone = $post_data["phone"];

        $item = DB::table($city_pool_table)->where('phone',$phone)->first();
        if(!$item) return response_error([],"不存在警告，请刷新页面重试！");

        return response_success($item,"");
    }




    // 【项目】【选项-信息】修改-radio-select-[option]-类型
    public function o1__project__item_field_set($post_data)
    {
        $messages = [
            'operate-category.required' => 'operate-category.required.',
            'operate-type.required' => 'operate-type.required.',
            'item-id.required' => 'item-id.required.',
            'column-type.required' => 'column-type.required.',
            'column-key.required' => 'column-key.required.',
        ];
        $v = Validator::make($post_data, [
            'operate-category' => 'required',
            'operate-type' => 'required',
            'item-id' => 'required',
            'column-type' => 'required',
            'column-key' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate_category = $post_data["operate-category"];
        if($operate_category != 'field-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["item-id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");


        $item = DK_Common__Project::withTrashed()->find($id);
        if(!$item) return response_error([],"该【项目】不存在，刷新页面重试！");


        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $operate_type = $post_data["operate-type"];

        $column_type = $post_data["column-type"];

        $column_key = $post_data["column-key"];
        $column_key2 = $post_data["column-key2"];

        $column_text_value = $post_data["field-set-text-value"];
        $column_textarea_value = $post_data["field-set-textarea-value"];
        $column_datetime_value = $post_data["field-set-datetime-value"];
        $column_date_value = $post_data["field-set-date-value"];
        $column_select_value = isset($post_data['field-set-select-value']) ? $post_data['field-set-select-value'] : '';
        $column_select_value2 = isset($post_data['field-set-select-value2']) ? $post_data['field-set-select-value2'] : '';
        $column_radio_value  = isset($post_data['field-set-radio-value']) ? $post_data['field-set-radio-value'] : '';

        if($column_type == 'text') $column_value = $column_text_value;
        else if($column_type == 'textarea') $column_value = $column_textarea_value;
        else if($column_type == 'radio') $column_value = $column_radio_value;
        else if($column_type == 'select') $column_value = $column_select_value;
        else if($column_type == 'select2') $column_value = $column_select_value;
        else if($column_type == 'datetime') $column_value = $column_datetime_value;
        else if($column_type == 'datetime_timestamp') $column_value = strtotime($column_datetime_value);
        else if($column_type == 'date') $column_value = $column_date_value;
        else if($column_type == 'date_timestamp') $column_value = strtotime($column_date_value);
        else $column_value = '';

        $before = $item->$column_key;
        $after = $column_value;


        $return['value'] = $column_value;
        $return['text'] = $column_value;


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($column_key == "name")
            {
                $is_repeat = DK_Common__Project::where(['name'=>$column_value])->where('id','<>',$id)->count("*");
                if($is_repeat) throw new Exception("名称重复！");
            }
            else if($column_key == "inspector_list")
            {
                if(!empty($post_data["column_value"]))
                {
//                    $product->peoples()->attach($post_data["peoples"]);
                    $current_time = time();
                    $inspector_list = $post_data["column_value"];
                    foreach($inspector_list as $i)
                    {
                        $inspector_list_insert[$i] = ['creator_id'=>$me->id,'department_id'=>$me->team_id,'relation_type'=>1,'created_at'=>$current_time,'updated_at'=>$current_time];
                    }
                    $item->pivot_project_user()->wherePivot('department_id',$me->team_id)->sync($inspector_list_insert);
//                    $mine->pivot_project_user()->syncWithoutDetaching($people_insert);
                }
                else
                {
                    $item->pivot_project_user()->wherePivot('department_id',$me->team_id)->detach();
                }
            }
            else if($column_key == "client_id")
            {
                if(in_array($column_value,[-1,0,'-1','0']))
                {
                }
                else
                {
                    $client = DK_Common__Client::withTrashed()->find($column_value);
                    if(!$client) throw new Exception("该【客户】不存在，刷新页面重试！");

                    $return['text'] = $client->name;
                }
            }
            else
            {
//            $item->timestamps = false;
            }

            $item->$column_key = $column_value;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Project--update--fail");

            if(false) throw new Exception("DK_Common__Project--update--fail");
            else
            {
                // 需要记录(本人修改已发布 || 他人修改)
//                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                if(true)
                {
                }
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["item_id"] = $id;
                    $record_data["operate_object"] = 61;
                    $record_data["operate_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_type"] = $column_type;
                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = $after;

                    if(in_array($column_key,['client_id']))
                    {
                        $record_data["before_id"] = $before;
                        $record_data["after_id"] = $column_value;
                    }

                    if($column_key == 'client_id')
                    {
                        $record_data["before_client_id"] = $before;
                        $record_data["after_client_id"] = $column_value;
                    }

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
                }
            }

            DB::commit();
            return response_success(['data'=>$return]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】字段修改
    public function o1__order__item_field_set($post_data)
    {
        $messages = [
            'operate-category.required' => 'operate-category.required.',
            'operate-type.required' => 'operate-type.required.',
            'item-id.required' => 'item-id.required.',
            'column-type.required' => 'column-type.required.',
            'column-key.required' => 'column-key.required.',
        ];
        $v = Validator::make($post_data, [
            'operate-category' => 'required',
            'operate-type' => 'required',
            'item-id' => 'required',
            'column-type' => 'required',
            'column-key' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate_category = $post_data["operate-category"];
        if($operate_category != 'field-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["item-id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        // 判断对象是否合法
        if(in_array($me->user_type,[84,88]) && $item->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");


        $operate_type = $post_data["operate-type"];

        $column_type = $post_data["column-type"];

        $column_key = $post_data["column-key"];
        $column_key2 = $post_data["column-key2"];

        $column_text_value = $post_data["field-set-text-value"];
        $column_textarea_value = $post_data["field-set-textarea-value"];
        $column_datetime_value = $post_data["field-set-datetime-value"];
        $column_date_value = $post_data["field-set-date-value"];
        $column_select_value = isset($post_data['field-set-select-value']) ? $post_data['field-set-select-value'] : '';
        $column_select_value2 = isset($post_data['field-set-select-value2']) ? $post_data['field-set-select-value2'] : '';
        $column_radio_value  = isset($post_data['field-set-radio-value']) ? $post_data['field-set-radio-value'] : '';

        if($column_type == 'text') $column_value = $column_text_value;
        else if($column_type == 'textarea') $column_value = $column_textarea_value;
        else if($column_type == 'radio')
        {
            $column_value = $column_radio_value;
        }
        else if($column_type == 'select') $column_value = $column_select_value;
        else if($column_type == 'select2') $column_value = $column_select_value;
        else if($column_type == 'datetime') $column_value = $column_datetime_value;
        else if($column_type == 'datetime_timestamp') $column_value = strtotime($column_datetime_value);
        else if($column_type == 'date') $column_value = $column_date_value;
        else if($column_type == 'date_timestamp') $column_value = strtotime($column_date_value);
        else $column_value = '';

        $before = $item->$column_key;
        $after = $column_value;
//        dd((string)$before.'-'.(string)$after.'-'.strlen($before));

        if($column_type == "radio")
        {
            $after = $column_value;
        }

        if($before == $after)
        {
            if($column_key == "client_phone")
            {
                return response_error([],"没有修改1！");
            }
            else if($column_key == "location_city")
            {
                if($item->$column_key2 == $column_select_value2) return response_error([],"没有修改2！");
            }
            else
            {
                return response_error([],"没有修改3！");
            }
        }

        $return['value'] = $column_value;
        $return['text'] = $column_value;


        if($column_key == "client_phone")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,84,88])) return response_error([],"你没有操作权限！");
        }
        else if($column_key == "inspected_description")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77])) return response_error([],"你没有操作权限！");
        }
        else
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,84,88])) return response_error([],"你没有操作权限！");
        }

        if(in_array($column_key,['client_id','project_id']))
        {
            if(in_array($column_value,[-1,0,'-1','0'])) return response_error([],"选择有误！");
        }



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $is_repeat = 0;
            if($column_key == "client_phone")
            {
                $project_id = $item->project_id;
                $client_phone = $item->client_phone;
                $column_value = $column_value;

                $is_repeat = DK_Common__Order::where(['project_id'=>$project_id,'client_phone'=>$column_value])
                    ->where('id','<>',$id)->where('is_published','=',1)->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Common__Delivery::where(['project_id'=>$project_id,'client_phone'=>$column_value])->count("*");
                }
                if($is_repeat > 0) $is_repeat += 1;
                $item->is_repeat = $is_repeat;
            }
            else if($column_key == "project_id")
            {
                if(in_array($column_value,[-1,0,'-1','0']))
                {
                }
                else
                {
                    $project = DK_Common__Project::withTrashed()->find($column_value);
                    if(!$project) throw new Exception("该【项目】不存在，刷新页面重试！");

                    $project_id = $item->project_id;
                    $client_phone = $item->client_phone;

                    $is_repeat = DK_Common__Order::where(['project_id'=>$column_value,'client_phone'=>$client_phone])
                        ->where('id','<>',$id)->where('is_published','=',1)->count("*");
                    if($is_repeat == 0)
                    {
                        $is_repeat = DK_Common__Delivery::where(['project_id'=>$column_value,'client_phone'=>$client_phone])->count("*");
                    }
                    if($is_repeat > 0) $is_repeat += 1;
                    $item->is_repeat = $is_repeat;

                    $return['text'] = $project->name;
                }
            }
            else if($column_key == "location_city")
            {
                $before = $item->location_city.' - '.$item->location_district;

                $column_value2 = $column_select_value2;
                $item->$column_key2 = $column_value2;

                $after = $column_value.' - '.$column_value2;
                $return['value2'] = $column_value2;
                $return['text'] = $after;
            }

            $item->$column_key = $column_value;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Common__Order--update--fail");
            else
            {

                $return['item'] = $item;

                // 需要记录(已发布 || 他人修改)
                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                {
                }
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 1;
                    $record_data["process_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_type"] = $column_type;
                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = $after;

                    if(in_array($column_key,['client_id','project_id']))
                    {
                        $record_data["before_id"] = $before;
                        $record_data["after_id"] = $column_value;
                    }


                    if($column_key == 'client_id')
                    {
                        $record_data["before_client_id"] = $before;
                        $record_data["after_client_id"] = $column_value;
                    }
                    else if($column_key == 'project_id')
                    {
                        $record_data["before_project_id"] = $before;
                        $record_data["after_project_id"] = $column_value;
                    }

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("DK_Common__Order__Operation_Record--insert--fail");
                }
            }

            DB::commit();
            return response_success(['data'=>$return]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }







    // 【工单】【文本】修改-文本-类型
    public function operate_item_order_info_text_set($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'order_id.required' => 'order_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'order_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'item-order-info-text-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["order_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $operate_type = $post_data["operate_type"];
        $column_key = $post_data["column_key"];
        $column_value = $post_data["column_value"];

        $before = $item->$column_key;

        if($column_key == "client_phone")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,81,84,88])) return response_error([],"你没有操作权限！");
        }
        else if($column_key == "inspected_description")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77])) return response_error([],"你没有操作权限！");
        }
        else if($column_key == "description")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,81,84,88])) return response_error([],"你没有操作权限！");
        }
        else
        {
            if(!in_array($me->user_type,[0,1,11,61,66,81,84,88])) return response_error([],"你没有操作权限！");
        }

        if(in_array($me->user_type,[84,88]) && $item->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $is_repeat = 0;
            if($column_key == "client_phone")
            {
                $project_id = $item->project_id;
                $client_phone = $item->client_phone;

                $is_repeat = DK_Common__Order::where(['project_id'=>$project_id,'client_phone'=>$column_value])
                    ->where('id','<>',$id)->where('is_published','=',1)->count("*");
//

                $item->is_repeat = $is_repeat;
            }

            $item->$column_key = $column_value;
            $bool = $item->save();
            if(!$bool) throw new Exception("item--update--fail");
            else
            {
                // 需要记录(本人修改已发布 || 他人修改)
                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                {
                }
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = $column_value;

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("insert--record--fail");
                }
            }

            DB::commit();
            return response_success(['is_repeat'=>$is_repeat]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】【时间】修改-时间-类型
    public function operate_item_order_info_time_set($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'order_id.required' => 'order_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'order_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'item-order-info-time-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["order_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该工单不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $operate_type = $post_data["operate_type"];
        $column_key = $post_data["column_key"];
        $column_value = $post_data["column_value"];
        $time_type = $post_data["time_type"];

        $before = $item->$column_key;


        // 应出发时间
        if($column_key == "should_departure_time" && $item->should_arrival_time)
        {
            if(strtotime($column_value) >= $item->should_arrival_time)
            {
                return response_error([],"应出发时间不能超过应到达时间！");
            }
        }
        // 应到达时间
        if($column_key == "should_arrival_time" && $item->should_departure_time)
        {
            if(strtotime($column_value) <= $item->should_departure_time)
            {
                return response_error([],"应到达时间不能在应出发时间之前！");
            }
        }

        // 实际出发时间
        if($column_key == "actual_departure_time")
        {
            if(strtotime($column_value) > time()) return response_error([],"时间不能超过当前！");
            if($item->actual_arrival_time)
            {
                if(strtotime($column_value) >= $item->actual_arrival_time)
                {
                    return response_error([],"出发时间不能超过到达时间！");
                }
            }
        }
        // 实际到达时间
        if($column_key == "actual_arrival_time")
        {
            if(strtotime($column_value) > time()) return response_error([],"时间不能超过当前！");
            if($item->actual_departure_time)
            {
                if(strtotime($column_value) <= $item->actual_departure_time)
                {
                    return response_error([],"到达时间不能在出发时间之前！");
                }
            }
            else return response_error([],"请先填写出发时间！");
        }

        // 经停到达时间
        if($column_key == "stopover_arrival_time")
        {
            if(!$item->stopover_place) return response_error([],"没有经停点！");
            if(strtotime($column_value) > time()) return response_error([],"时间不能超过当前！");
            if($item->actual_departure_time)
            {
                if(strtotime($column_value) <= $item->actual_departure_time)
                {
                    return response_error([],"经停点-到达时间不能在（实际）出发时间之前！");
                }
            }
            else return response_error([],"请先填写（实际）出发时间！");
        }
        // 经停出发时间
        if($column_key == "stopover_departure_time")
        {
            if(!$item->stopover_place) return response_error([],"没有经停点！");
            if(strtotime($column_value) > time()) return response_error([],"时间不能超过当前！");
            if($item->stopover_arrival_time)
            {
                if(strtotime($column_value) <= $item->stopover_arrival_time)
                {
                    return response_error([],"（经停点）出发时间不能在（经停点）到达时间之前！");
                }
            }
            else return response_error([],"请先填写（经停点）到达时间！");
        }


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $item->$column_key = strtotime($column_value);
            $bool = $item->save();
            if(!$bool) throw new Exception("item--update--fail");
            else
            {
                // 需要记录(已发布 || 他人修改)
                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                {
                }
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_type"] = $time_type;
                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = strtotime($column_value);

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("insert--record--fail");
                }
            }

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】【选项】修改-radio-select-[option]-类型
    public function operate_item_order_info_option_set($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'order_id.required' => 'order_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'order_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'item-order-info-option-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["order_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $operate_type = $post_data["operate_type"];
        $column_key = $post_data["column_key"];
        $column_value = $post_data["column_value"];

        $before = $item->$column_key;
        $after = $column_value;

        if($column_key == "location_city")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,81,84,88])) return response_error([],"你没有操作权限！");
        }
        else
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,81,84,88])) return response_error([],"你没有操作权限！");
        }

        if(in_array($me->user_type,['client_id','project_id']))
        {
            if(in_array($column_value,["-1",-1])) return response_error([],"选择有误！");
        }


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if($column_key == "project_id")
            {
                if($column_value == 0)
                {
                }
                else
                {
                    $project = DK_Common__Project::withTrashed()->find($column_value);
                    if(!$project) throw new Exception("该【项目】不存在，刷新页面重试！");

                    $project_id = $item->project_id;
                    $client_phone = $item->client_phone;

                    $is_repeat = DK_Common__Order::where(['project_id'=>$column_value,'client_phone'=>$client_phone])
                        ->where('id','<>',$id)->where('is_published','=',1)->count("*");
                    $item->is_repeat = $is_repeat;
                }
            }
            else if($column_key == "location_city")
            {
                $column_key2 = $post_data["column_key2"];
                $column_value2 = $post_data["column_value2"];

                $before = $item->location_city.' - '.$item->location_district;
                $after = $column_value.' - '.$column_value2;

                $item->$column_key2 = $column_value2;
            }

            $item->$column_key = $column_value;
            $bool = $item->save();
            if(!$bool) throw new Exception("order--update--fail");
            else
            {


                // 需要记录(已发布 || 他人修改)
                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                {
                }
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = $after;

                    if(in_array($column_key,['client_id','project_id']))
                    {
                        $record_data["before_id"] = $before;
                        $record_data["after_id"] = $column_value;
                    }



                    if($column_key == 'client_id')
                    {
                        $record_data["before_client_id"] = $before;
                        $record_data["after_client_id"] = $column_value;
                    }
                    else if($column_key == 'project_id')
                    {
                        $record_data["before_project_id"] = $before;
                        $record_data["after_project_id"] = $column_value;
                    }

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("insert--record--fail");
                }
            }

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }




    // 【工单】交付
    public function operate_item_order_deliver($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
            'project_id.required' => '请选择项目',
            'client_id.required' => '请选择客户',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
            'project_id' => 'required',
            'client_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-deliver') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
        $client_phone = $item->client_phone;

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,61,66])) return response_error([],"你没有操作权限！");
//        if(in_array($me->user_type,[71,87]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $delivered_result = $post_data["delivered_result"];
        if(!in_array($delivered_result,config('info.delivered_result'))) return response_error([],"交付结果参数有误！");


        $project_id = $post_data["project_id"];
        $client_id = $post_data["client_id"];
        if(in_array($project_id,['-1','0',-1,0]) && in_array($client_id,['-1','0',-1,0]))
        {
            $project = DK_Common__Project::find($item->project_id);
            if($project->client_id != 0)
            {
                $delivered_client_id = $project->client_id;
                $client = DK_Common__Client::find($delivered_client_id);
                if(!$client) return response_error([],"客户不存在！");
            }
            else $delivered_client_id = 0;

            $delivered_project_id = $item->project_id;
        }
        else if(!in_array($project_id,['-1','0',-1,0]) && !in_array($client_id,['-1','0',-1,0]))
        {
            $project = DK_Common__Project::find($project_id);
            if(!$project) return response_error([],"项目不存在！");

            $client = DK_Common__Client::find($client_id);
            if(!$client) return response_error([],"客户不存在！");

            $delivered_project_id = $project_id;
            $delivered_client_id = $client_id;
        }
        else
        {
            return response_error([],"项目和客户必须同时选择或同时不选！");
        }



        // 是否已经分发
        $is_distributed_list = DK_Common__Delivery::where(['client_id'=>$client_id,'client_phone'=>$client_phone])
            ->whereNotIn('delivered_result',['拒绝','驳回'])
            ->get();
        if(count($is_distributed_list) > 0)
        {
            return response_error([],"该客户已经交付过该号码，不可以重复分发！");
        }

        // 是否已经交付
        $is_order_list = DK_Common__Order::with('project_er')
            ->where(['client_phone'=>$client_phone])
            ->whereIn('delivered_result',["正常交付","折扣交付","郊区交付","内部交付"])
            ->get();
//        dd($is_order_list->toArray());

        if(count($is_order_list) > 0)
        {
            foreach($is_order_list as $o)
            {
                if($o->client_id == $delivered_client_id)
                {
                    return response_error([],"该号码正常交付过该客户，不要重复交付！");
                }

//                if($o->project_er->client_id == $delivered_client_id)
//                {
//                    return dd($o->project_er->client_id.'-'.$delivered_client_id);
//                    return response_error([],"该号码正常交付过【默认】客户，不要重复交付！");
//                }
            }
        }

        $before = $item->delivered_result;

        $delivered_description = $post_data["delivered_description"];
        $recording_address = $post_data["recording_address"];

        $is_distributive_condition = $post_data["is_distributive_condition"];

        $date = date("Y-m-d");
        $is_new = 0;

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
//            if($delivered_client_id != "-1" && $delivered_result == "正常交付")
            if($delivered_client_id != "-1" && in_array($delivered_result,["正常交付","折扣交付","郊区交付","内部交付"]))
            {
                $pivot_delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$item->id])->first();
                if($pivot_delivery)
                {
                    if($client)
                    {
                        $pivot_delivery->company_id = $client->company_id;
                        $pivot_delivery->channel_id = $client->channel_id;
                        $pivot_delivery->business_id = $client->business_id;
                    }
                    $pivot_delivery->project_id = $delivered_project_id;
                    $pivot_delivery->client_id = $delivered_client_id;
                    $pivot_delivery->delivered_result = $delivered_result;
                    $pivot_delivery->delivered_date = $date;
                    $bool_0 = $pivot_delivery->save();
                    if(!$bool_0) throw new Exception("pivot_client_delivery--update--fail");
                }
                else
                {
                    $is_new = 1;
                    $pivot_delivery = new DK_Common__Delivery;
                    if($client)
                    {
                        $pivot_delivery_data["company_id"] = $client->company_id;
                        $pivot_delivery_data["channel_id"] = $client->channel_id;
                        $pivot_delivery_data["business_id"] = $client->business_id;
                    }
                    $pivot_delivery_data["order_category"] = $item->order_category;
                    $pivot_delivery_data["pivot_type"] = 95;
                    $pivot_delivery_data["project_id"] = $delivered_project_id;
                    $pivot_delivery_data["client_id"] = $delivered_client_id;
                    $pivot_delivery_data["original_project_id"] = $item->project_id;
                    $pivot_delivery_data["order_id"] = $item->id;
                    $pivot_delivery_data["client_type"] = $item->client_type;
                    $pivot_delivery_data["client_phone"] = $item->client_phone;
                    $pivot_delivery_data["delivered_result"] = $delivered_result;
                    $pivot_delivery_data["delivered_date"] = $date;
                    $pivot_delivery_data["creator_id"] = $me->id;

                    $bool_0 = $pivot_delivery->fill($pivot_delivery_data)->save();
                    if(!$bool_0) throw new Exception("insert--pivot_client_delivery--fail");
                }
            }



            $item->is_distributive_condition = $is_distributive_condition;
            $item->client_id = $delivered_client_id;
            $item->deliverer_id = $me->id;
            $item->delivered_status = 1;
            $item->delivered_result = $delivered_result;
            $item->delivered_description = $delivered_description;
            $item->recording_address = $recording_address;
            $item->delivered_at = time();
            $item->delivered_date = $date;
            $bool = $item->save();
            if(!$bool) throw new Exception("item--update--fail");
            else
            {
                $record = new DK_Common__Order__Operation_Record;

                $record_data["ip"] = Get_IP();
                $record_data["record_object"] = 21;
                $record_data["record_category"] = 11;
                $record_data["record_type"] = 1;
                $record_data["creator_id"] = $me->id;
                $record_data["order_id"] = $id;
                $record_data["operate_object"] = 71;
                $record_data["operate_category"] = 95;
                $record_data["operate_type"] = 1;
                $record_data["column_name"] = "delivered_result";

                $record_data["before"] = $before;
                $record_data["after"] = $delivered_result;

//                $record_data["before_client_id"] = $before;
//                $record_data["after_client_id"] = $client_id;

                $bool_1 = $record->fill($record_data)->save();
                if(!$bool_1) throw new Exception("insert--record--fail");
            }

            DB::commit();


            $client = DK_Common__Client::find($delivered_client_id);
            if($client->is_automatic_dispatching == 1)
            {
                AutomaticDispatchingJob::dispatch($client->id);
            }

            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }


        $is_new = 0;
        if($is_new == 1)
        {
            if($client)
            {
            }
            else
            {
                $client = DK_Common__Client::find($client_id);

                if(in_array($client_id,['-1','0',-1,0]))
                {
                    $client = DK_Common__Client::find($delivered_client_id);
                }

            }
            $is_automatic_dispatching = $client->is_automatic_dispatching;
            if($is_automatic_dispatching == 1)
            {

                $staff_list = DK_Common__Client_User::select('id','client_id','is_take_order','is_take_order_date','is_take_order_datetime')
                    ->where('client_id',$delivered_client_id)
                    ->where('is_take_order',1)
                    ->where('is_take_order_date',date('Y-m-d'))
                    ->orderBy('is_take_order_datetime','asc')
                    ->get();
                $staff_list = $staff_list->values(); // 重置索引确保从0开始
                $staffCount = $staff_list->count();
                if($staffCount > 0)
                {
                    // 使用原子锁避免并发冲突
                    $lock = Cache::lock("client:{$delivered_client_id}:assign_lock", 10);
//                    if (!$lock->get())
//                    {
//                        abort(423, '系统正在分配任务中，请稍后重试');
//                    }

                    // 启动数据库事务
                    DB::beginTransaction();
                    try
                    {
                        // 尝试获取锁，最多等待5秒
                        $lock->block(5); // 这里会阻塞直到获取锁或超时

                        // 从缓存获取上次位置（不存在则初始化为0）
                        $lastIndex = Cache::get("client:{$delivered_client_id}:last_staff_index", 0);
                        $currentIndex = $lastIndex % $staffCount;
                        $newIndex = $currentIndex;

                        $staff = $staff_list[$currentIndex];
                        $pivot_delivery->client_staff_id = $staff->id;
                        $pivot_delivery->save();

                        // 计算下一个索引
                        $currentIndex = ($currentIndex + 1) % $staffCount;
                        $newIndex = $currentIndex; // 记录最后的下一个位置

                        // 将新位置写入缓存（有效期10小时）
                        Cache::put(
                            "client:{$delivered_client_id}:last_staff_index",
                            $newIndex,
                            now()->addHours(10)
                        );

                        DB::commit();
                        optional($lock)->release(); // 确保无论如何都释放锁
                        return response_success([]);
                    }
                    catch (Exception $e)
                    {
                        DB::rollback();
//                        $lock->release();
                        optional($lock)->release(); // 确保无论如何都释放锁
                        $msg = '操作失败，请重试！';
                        $msg = $e->getMessage();
//                        exit($e->getMessage());
                        return response_fail([],$msg);
                    }
                    finally
                    {
//                        $lock->release();
                        optional($lock)->release(); // 确保无论如何都释放锁
                    }
                }
                else
                {
                    return response_success([]);
                }
            }
            else
            {
                return response_success([]);
            }
        }
        else
        {
            return response_success([]);
        }

    }
    // 【工单】批量-交付
    public function operate_item_order_bulk_deliver($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'ids.required' => 'ids.required.',
            'project_id.required' => 'project_id.required.',
            'client_id.required' => 'client_id.required.',
            'delivered_result.required' => 'delivered_result.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'ids' => 'required',
            'project_id' => 'required',
            'client_id' => 'required',
            'delivered_result' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-delivered-bulk') return response_error([],"参数[operate]有误！");
        $ids = $post_data['ids'];
        $ids_array = explode("-", $ids);

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,61,66])) return response_error([],"你没有操作权限！");
//        if(in_array($me->user_type,[71,87]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $delivered_result = $post_data["delivered_result"];
        if(!in_array($delivered_result,config('info.delivered_result'))) return response_error([],"交付结果参数有误！");


        $project_id = $post_data["project_id"];
        $client_id = $post_data["client_id"];
        if(in_array($project_id,['-1','0',-1,0]) && in_array($client_id,['-1','0',-1,0]))
        {
//            $project = DK_Common__Project::find($item->project_id);
//            if($project->client_id != 0) $client_id = $project->client_id;
//
//            $delivered_project_id = $item->project_id;
        }
        else if(!in_array($project_id,['-1','0',-1,0]) && !in_array($client_id,['-1','0',-1,0]))
        {
            $project = DK_Common__Project::find($project_id);
            if(!$project) return response_error([],"项目不存在！");

            $client = DK_Common__Client::find($client_id);
            if(!$client) return response_error([],"客户不存在！");

            $delivered_project_id = $project_id;
        }
        else
        {
            return response_error([],"项目和客户必须同时选择或同时不选！");
        }


        $delivered_description = $post_data["delivered_description"];

        $date = date("Y-m-d");


        $sorted = collect($ids_array)->sort();

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
//            $delivered_para['project_id'] = $project_id;
//            $delivered_para['client_id'] = $client_id;
//            $delivered_para['deliverer_id'] = $me->id;
//            $delivered_para['delivered_status'] = 1;
//            $delivered_para['delivered_result'] = $delivered_result;
//            $delivered_para['delivered_at'] = time();

//            $bool = DK_Common__Order::whereIn('id',$ids_array)->update($delivered_para);
//            if(!$bool) throw new Exception("item--update--fail");
//            else
//            {
//            }

            $count = 0;
            $msg = '';
            $ids = [];
            foreach($sorted as $key => $id)
            {

                $item = DK_Common__Order::withTrashed()->find($id);
                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");


                if(in_array($project_id,['-1','0',-1,0]) && in_array($client_id,['-1','0',-1,0]))
                {
                    $project = DK_Common__Project::find($item->project_id);
                    if($project->client_id != 0)
                    {
                        $delivered_client_id = $project->client_id;
                        $client = DK_Common__Client::find($delivered_client_id);
                        if(!$client) return response_error([],"客户不存在！");
                    }
                    else $delivered_client_id = 0;

                    $delivered_project_id = $item->project_id;
                }
                else
                {
                    $delivered_project_id = $project_id;
                    $delivered_client_id = $client_id;
                }


                // 订单重复
                $order_repeated = DK_Common__Order::withTrashed()->where('id','!=',$id)
                    ->where('client_phone',$item->client_phone)
                    ->where('client_id',$delivered_client_id)
                    ->whereNotIn('delivered_result',['拒绝','驳回'])
                    ->get();
                if(count($order_repeated) > 0)
                {
                    $msg = '有部分重复交付';
                    continue;
                }

                // 交付重复
                $delivery_repeated = DK_Common__Delivery::where(['client_id'=>$delivered_client_id,'client_phone'=>$item->client_phone])
                    ->get();
                if(count($delivery_repeated) > 0)
                {
                    $msg = '有部分重复交付';
                    continue;
                }


//                if(!in_array($delivered_client_id,['-1','0',-1,0]) && $delivered_result == "正常交付")
                if(!in_array($delivered_client_id,['-1','0',-1,0]) && in_array($delivered_result,["正常交付","折扣交付","郊区交付","内部交付"]))
                {
                    $pivot_delivery = DK_Common__Delivery::where(['delivery_type'=>1,'order_id'=>$id])->first();
                    if($pivot_delivery)
                    {
                        if($client)
                        {
                            $pivot_delivery->company_id = $client->company_id;
                            $pivot_delivery->channel_id = $client->channel_id;
                            $pivot_delivery->business_id = $client->business_id;
                        }
                        $pivot_delivery->project_id = $delivered_project_id;
                        $pivot_delivery->client_id = $delivered_client_id;
                        $pivot_delivery->delivered_result = $delivered_result;
                        $pivot_delivery->delivered_date = $date;
                        $bool_0 = $pivot_delivery->save();
                        if(!$bool_0) throw new Exception("pivot_client_delivery--update--fail");
                    }
                    else
                    {
                        if($client)
                        {
                            $pivot_delivery_data["company_id"] = $client->company_id;
                            $pivot_delivery_data["channel_id"] = $client->channel_id;
                            $pivot_delivery_data["business_id"] = $client->business_id;
                        }
                        $pivot_delivery = new DK_Common__Delivery;
                        $pivot_delivery_data["order_category"] = $item->order_category;
                        $pivot_delivery_data["pivot_type"] = 95;
                        $pivot_delivery_data["project_id"] = $delivered_project_id;
                        $pivot_delivery_data["client_id"] = $delivered_client_id;
                        $pivot_delivery_data["original_project_id"] = $item->project_id;
                        $pivot_delivery_data["order_id"] = $item->id;
                        $pivot_delivery_data["client_type"] = $item->client_type;
                        $pivot_delivery_data["client_phone"] = $item->client_phone;
                        $pivot_delivery_data["delivered_result"] = $delivered_result;
                        $pivot_delivery_data["delivered_date"] = $date;
                        $pivot_delivery_data["creator_id"] = $me->id;

                        $bool_0 = $pivot_delivery->fill($pivot_delivery_data)->save();
                        if(!$bool_0) throw new Exception("insert--pivot_client_delivery--fail");
                    }
                }


                $before = $item->delivered_result;

                $item->client_id = $delivered_client_id;
                $item->deliverer_id = $me->id;
                $item->delivered_status = 1;
                $item->delivered_result = $delivered_result;
                $item->delivered_description = $delivered_description;
                $item->delivered_at = time();
                $item->delivered_date = $date;
                $bool = $item->save();
                if(!$bool) throw new Exception("item--update--fail");
                else
                {
                    $record = new DK_Common__Order__Operation_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 95;
                    $record_data["operate_type"] = 1;
                    $record_data["column_name"] = "delivered_result";

                    $record_data["before"] = $before;
                    $record_data["after"] = $delivered_result;

//                $record_data["before_client_id"] = $before;
//                $record_data["after_client_id"] = $client_id;

                    $bool_1 = $record->fill($record_data)->save();
                    if(!$bool_1) throw new Exception("insert--record--fail");
                }

                $count += 1;
                $ids[] = $id;

            }


            DB::commit();


            $client = DK_Common__Client::find($delivered_client_id);
            if($client->is_automatic_dispatching == 1)
            {
                AutomaticDispatchingJob::dispatch($client->id);
            }

            return response_success(['ids'=>$ids],$msg);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }



//        // 启动数据库事务
//        DB::beginTransaction();
//        try
//        {
//            foreach($ids_array as $key => $id)
//            {
//
//                $item = DK_Common__Order::withTrashed()->find($id);
//                if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
//
//                if(in_array($client_id,['-1','0',-1,0]))
//                {
//                    $project = DK_Common__Project::find($item->project_id);
//                    if($project->client_id != 0)
//                    {
//                        $delivered_client_id = $project->client_id;
//                    }
//                    else $delivered_client_id = 0;
//                }
//                else
//                {
//                    $delivered_client_id = $client_id;
//                }
//
//                $is_new = 1;
//                if($is_new == 1)
//                {
//                    $client = DK_Common__Client::find($delivered_client_id);
//                    $is_automatic_dispatching = $client->is_automatic_dispatching;
//                    if($is_automatic_dispatching == 1)
//                    {
//
//                        $staff_list = DK_Common__Client_User::select('id','client_id','is_take_order','is_take_order_date','is_take_order_datetime')
//                            ->where('client_id',$delivered_client_id)
//                            ->where('is_take_order',1)
//                            ->where('is_take_order_date',date('Y-m-d'))
//                            ->orderBy('is_take_order_datetime','asc')
//                            ->get();
//                        $staff_list = $staff_list->values(); // 重置索引确保从0开始
//                        $staffCount = $staff_list->count();
//                        if($staffCount > 0)
//                        {
//                            // 使用原子锁避免并发冲突
//                            $lock = Cache::lock("client:{$delivered_client_id}:assign_lock", 10);
//                            if (!$lock->get())
//                            {
//                                dd(1);
//                            }
//                            else
//                                {
//                                    // 尝试获取锁，最多等待5秒
//                                    $lock->block(5); // 这里会阻塞直到获取锁或超时
//
//                                    // 从缓存获取上次位置（不存在则初始化为0）
//                                    $lastIndex = Cache::get("client:{$delivered_client_id}:last_staff_index", 0);
//                                    $currentIndex = $lastIndex % $staffCount;
//                                    $newIndex = $currentIndex;
//
//                                    $staff = $staff_list[$currentIndex];
//                                    $pivot_delivery->client_staff_id = $staff->id;
//                                    $pivot_delivery->save();
//
//                                    // 计算下一个索引
//                                    $currentIndex = ($currentIndex + 1) % $staffCount;
//                                    $newIndex = $currentIndex; // 记录最后的下一个位置
//
//                                    // 将新位置写入缓存（有效期10小时）
//                                    Cache::put(
//                                        "client:{$delivered_client_id}:last_staff_index",
//                                        $newIndex,
//                                        now()->addHours(10)
//                                    );
//
//                                    optional($lock)->release(); // 确保无论如何都释放锁
//
//                            }
//
//                        }
//                    }
//                }
//            }
//
//            DB::commit();
//            return response_success([]);
//        }
//        catch (Exception $e)
//        {
//            DB::rollback();
////            dd(2);
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//            $msg = '操作失败，请重试！';
//            $msg = $e->getMessage();
////                        exit($e->getMessage());
//            return response_fail([],$msg);
//        }
//        finally
//        {
////                        $lock->release();
////            optional($lock)->release(); // 确保无论如何都释放锁
//        }


    }
    // 【工单】【获取】正常交付记录
    public function operate_item_order_deliver_get_delivered($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-deliver-get-delivered') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该工单不存在，刷新页面重试！");

        $this->get_me();
        $me = $this->me;
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $client_phone = $item->client_phone;


        $order_repeat = DK_Common__Order::select('id','client_id','project_id','client_phone','creator_id')
            ->with([
                'creator'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name','alias_name'); }
            ])->where(['client_phone'=>$client_phone])
//            ->where('id','<>',$id)
//            ->where('delivered_status',1)
            ->where(function ($query) use($id) {
                $query->where('id','<>',$id)
                    ->orWhere(function($query) use($id) { $query->where('id',$id)->where('delivered_status',1); } );
            })
            ->where('is_published','=',1)
            ->get();
        $return['order_repeat'] = $order_repeat;

        $deliver_repeat = DK_Common__Delivery::select('id','client_id','order_id','project_id','client_phone','creator_id')
            ->with([
                'creator'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name','alias_name'); }
            ])->where(['client_phone'=>$client_phone])->get();
        $return['deliver_repeat'] = $deliver_repeat;


        return response_success($return,"");

    }
    // 【工单】下载录音
    public function operate_item_order_download_recording($post_data)
    {
//        dd($post_data);
//        return response_success([]);
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order-download-recording') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = DK_Common__Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该内容不存在，刷新页面重试！");
        $client_phone = $item->client_phone;

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,9,11,71,77,61,66])) return response_error([],"你没有操作权限！");
//        if(in_array($me->user_type,[71,87]) && $item->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

//        $call_list = DK_CC_Call_Record::select('id','recordFile')->where('staffNo',$item->api_staffNo)->where('callee',$item->client_phone)->get();

        $file_list = [];
        $i['name'] = $item->client_phone.'-'.$item->id.'.mp3';
        $i['path'] = $item->recording_address;
        $i['url'] = $item->recording_address;
        $i['call_record_id'] = $item->call_record_id;
        $file_list[] = $i;

        return response_success(json_encode($file_list));

    }




    // 【api】推送订单
    public function operate_api_push_order($post_data)
    {
        $this->get_me();
        $me = $this->me;
        $customer = $me->customer_er;


        $url = "http://8.142.7.121:9091/api/zl/order?token=zd1a1e02dbe547dt";

//        $API_ID = $customer->api_id;
//        $API_Password = $customer->api_password;
//        $timestamp = time();
//        $seq = $id;
//        $digest = md5($API_ID.'@'.$timestamp.'@'.$seq.'@'.$API_Password);


        $post_data = json_encode($post_data);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "Accept: application/json"));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true); // post数据
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data); // post的变量
        $result = curl_exec($ch);
        if(curl_errno($ch))
        {
            $return['success'] = false;
            $return['msg'] =  "cURL Error: " . curl_error($ch);
        }
        else
        {
            $return['success'] = true;
            $return['result'] =  $result;
        }
        curl_close($ch);
        return $return;
    }



    // 【内容】返回-内容-HTML
    public function get_the_user_html($item)
    {
        $item->custom = json_decode($item->custom);
        $user_array[0] = $item;
        $return['user_list'] = $user_array;

        // method A
        $item_html = view(env('TEMPLATE_STAFF_FRONT').'component.user-list')->with($return)->__toString();
//        // method B
//        $item_html = view(env('TEMPLATE_STAFF_FRONT').'component.item-list')->with($return)->render();
//        // method C
//        $view = view(env('TEMPLATE_STAFF_FRONT').'component.item-list')->with($return);
//        $item_html=response($view)->getContent();

        return $item_html;
    }

    // 【内容】返回-内容-HTML
    public function get_the_item_html($item)
    {
        $item->custom = json_decode($item->custom);
        $item_array[0] = $item;
        $return['item_list'] = $item_array;

        // method A
        $item_html = view(env('TEMPLATE_STAFF_FRONT').'component.item-list')->with($return)->__toString();
//        // method B
//        $item_html = view(env('TEMPLATE_STAFF_FRONT').'component.item-list')->with($return)->render();
//        // method C
//        $view = view(env('TEMPLATE_STAFF_FRONT').'component.item-list')->with($return);
//        $item_html=response($view)->getContent();

        return $item_html;
    }

    // 【内容】删除-内容-附属文件
    public function delete_the_item_files($item)
    {
        $mine_id = $item->id;
        $mine_cover_pic = $item->cover_pic;
        $mine_attachment_src = $item->attachment_src;
        $mine_content = $item->content;

        // 删除二维码
        if(file_exists(storage_path("resource/unique/qr_code/".'qr_code_item_'.$mine_id.'.png')))
        {
            unlink(storage_path("resource/unique/qr_code/".'qr_code_item_'.$mine_id.'.png'));
        }

        // 删除原封面图片
        if(!empty($mine_cover_pic) && file_exists(storage_path("resource/" . $mine_cover_pic)))
        {
            unlink(storage_path("resource/" . $mine_cover_pic));
        }

        // 删除原附件
        if(!empty($mine_attachment_src) && file_exists(storage_path("resource/" . $mine_attachment_src)))
        {
            unlink(storage_path("resource/" . $mine_attachment_src));
        }

        // 删除UEditor图片
        $img_tags = get_html_img($mine_content);
        foreach ($img_tags[2] as $img)
        {
            if (!empty($img) && file_exists(public_path($img)))
            {
                unlink(public_path($img));
            }
        }
    }





    // 【修改记录】返回-列表-数据
    public function get_record_list_for_all_datatable($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $query = DK_Common__Order__Operation_Record::select('*')->withTrashed()
            ->with('creator')
//            ->where(['owner_id'=>100,'item_category'=>100])
//            ->where('item_type', '!=',0);
            ->where(['record_object'=>21,'operate_object'=>71]);

        if(!empty($post_data['name'])) $query->where('name', 'like', "%{$post_data['name']}%");
        if(!empty($post_data['title'])) $query->where('title', 'like', "%{$post_data['title']}%");
        if(!empty($post_data['tag'])) $query->where('tag', 'like', "%{$post_data['tag']}%");


        // 创建方式 [人工|导入|api]
        if(isset($post_data['operate_type']))
        {
            if(!in_array($post_data['operate_type'],[-1,'-1']))
            {
                $query->where('operate_type', $post_data['operate_type']);
            }
        }

        // 员工
        if(!empty($post_data['staff']))
        {
            if(!in_array($post_data['staff'],[-1,0,'-1','0']))
            {
                $query->where('creator_id', $post_data['staff']);
            }
        }


        if($me->user_type == 11)
        {
            // 总经理
        }
        // 质检经理
        else if($me->user_type == 71)
        {

            $subordinates_array = DK_Common__Staff::select('id')->where('superior_id',$me->id)->get()->pluck('id')->toArray();

            $query->where(function($query) use($me,$subordinates_array) {
                $query->where('creator_id',$me->id)->orWhereIn('creator_id',$subordinates_array);
            });

        }
        else if($me->user_type == 77)
        {
            // 质检员
            $query->where('creator_id',$me->id);

        }
        else
        {

        }

        $item_type = isset($post_data['item_type']) ? $post_data['item_type'] : '';
        if($item_type == "record") $query->where('operate_category', 109);
//        else if($item_type == "object") $query->where('item_type', 1);
//        else if($item_type == "people") $query->where('item_type', 11);
//        else if($item_type == "product") $query->where('item_type', 22);
//        else if($item_type == "event") $query->where('item_type', 33);
//        else if($item_type == "conception") $query->where('item_type', 91);


        $total = $query->count();

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start']) ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 20;

        // 限制最大条数，防止 -1 全表拉取
        if($limit == -1 || $limit > 200) $limit = 200;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->get();

        foreach ($list as $k => $v)
        {
//            $list[$k]->description = replace_blank($v->description);
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }





}