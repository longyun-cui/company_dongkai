<!-- Main Header -->
<header class="main-header">


    <input type="hidden" name="recording-speed" value="1.25" readonly>

    <!-- Logo -->
    <a href="{{url('/')}}" class="logo">
        <!-- mini logo for sidebar mini 50x50 pixels -->
        <span class="logo-mini"><b>工</b></span>
        <!-- logo for regular state and mobile devices -->
        <span class="logo-lg"><b>员工系统</b></span>
    </a>

    <!-- Header Navbar -->
    <nav class="navbar navbar-static-top" role="navigation">
        <!-- Sidebar toggle button-->
        <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Toggle navigation</span>
        </a>
        <div class="collapse navbar-collapse pull-left" id="navbar-collapse">
            <ul class="nav navbar-nav">
                <li class="active-">
                    <a href="javascript:void(0);" style="color:#fff;">
                        <b>
                            @yield('title')
                            <span class="sr-only">@yield('title')</span>
                        </b>
                        @yield('title-2')
                        @yield('title-3')
                    </a>
                </li>
            </ul>
        </div>
        <!-- Navbar Right Menu -->
        <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">


                {{--<!-- Add Menu -->--}}
                @if(in_array($me->staff_category,[0,1]))
                <li class="dropdown tasks-menu add-menu">
                    <!-- Menu toggle button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-plus"></i>
                    </a>
                    <ul class="dropdown-menu">



                        @if(in_array($me->staff_category,[0]))
                        <li class="header _none">
                            <a href="{{ url('/item/order-create') }}">
                                <i class="fa fa-plus text-yellow"></i> 添加工单
                            </a>
                        </li>
                        @endif


                        @if(in_array($me->staff_category,[0,1]))
                        <li class="header">
                            <a class="modal-show--for--order--import--by-txt"
                               data-form-id="form--for--order--import--by-txt"
                               data-modal-id="modal--for--order--import--by-txt"
                               data-title="去重导入"
                            >
                                <i class="fa fa-file-text-o text-yellow"></i> 导入工单
                            </a>
                        </li>
                        @endif

                        <li class="footer"><a href="#">See All Messages</a></li>
                    </ul>
                </li>
                @endif





                {{--生产统计--}}
                @if(in_array($me->staff_category,[0,1,9,11,41,51,61,71]))
                <li class="dropdown tasks-menu add-menu">

                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        统计 <span class="caret"></span>
                    </a>

                    <ul class="dropdown-menu right" role="menu">


                        @if(in_array($me->staff_category,[0,1,9,51,61,71]))
                        <li class="header margin-bottom-8px">生产统计</li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,41,51,61,71]) && $me->staff_position <= 100)
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-production-project"
                               data-title='<i class="fa fa-area-chart text-blue"></i> <span>项目看板</span>'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-production-project"
                               data-datatable-target="statistic-production-project"
                               data-datatable-clone-object="statistic-production-project-clone"
                            >
                                <i class="fa fa-area-chart text-blue"></i> <span>项目看板</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,71]) && $me->staff_position <= 31)
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-production-team"
                               data-title='<i class="fa fa-area-chart text-blue"></i> <span>团队看板</span>'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-production-team"
                               data-datatable-target="statistic-production-team"
                               data-datatable-clone-object="statistic-production-team-clone"
                            >
                                <i class="fa fa-area-chart text-blue"></i> <span>团队看板</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,41,71]) && $me->staff_position <= 61)
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-production-team-v2"
                               data-title='<i class="fa fa-area-chart text-blue"></i> <span>团队成单</span>'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-production-team-v2"
                               data-datatable-target="statistic-production-team-v2"
                               data-datatable-clone-object="statistic-production-team-v2-clone"
                            >
                                <i class="fa fa-area-chart text-blue"></i> <span>团队成单</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,41,71]) && $me->staff_position <= 61)
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-production-team-v3"
                               data-title='<i class="fa fa-area-chart text-blue"></i> <span>成单渠道</span>'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-production-team-v3"
                               data-datatable-target="statistic-production-team-v3"
                               data-datatable-clone-object="statistic-production-team-v3-clone"
                            >
                                <i class="fa fa-area-chart text-blue"></i> <span>成单渠道</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,41,71]) && $me->staff_position <= 61)
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-production-order-rejected"
                               data-title='<i class="fa fa-area-chart text-red"></i> <span>拒单统计</span>'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-production-order-rejected"
                               data-datatable-target="statistic-production-order-rejected"
                               data-datatable-clone-object="statistic-production-order-rejected-clone"
                            >
                                <i class="fa fa-area-chart text-red"></i> <span>拒单统计</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif




                        @if(in_array($me->staff_category,[0,1,9,71]))
                        <li class="header margin-bottom-8px">交付统计</li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,71]))
                            <li>
                                <a href="javascript:void(0);" class="tab-control datatable-control"
                                   data-type="create"
                                   data-unique="y"
                                   data-id="statistic-marketing-project"
                                   data-title='<i class="fa fa-area-chart text-green"></i> (项目)交付看板'
                                   data-content=''

                                   data-datatable-type="create"
                                   data-datatable-unique="y"
                                   data-datatable-id="datatable-statistic-marketing-project"
                                   data-datatable-target="statistic-marketing-project"
                                   data-datatable-clone-object="statistic-marketing-project-clone"
                                >
                                    <i class="fa fa-area-chart text-green"></i> <span>(项目)交付看板</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,71]))
                            <li>
                                <a href="javascript:void(0);" class="tab-control datatable-control"
                                   data-type="create"
                                   data-unique="y"
                                   data-id="statistic-marketing-project-team"
                                   data-title='<i class="fa fa-area-chart text-green"></i> (项目)交付-团队贡献'
                                   data-content=''

                                   data-datatable-type="create"
                                   data-datatable-unique="y"
                                   data-datatable-id="datatable-statistic-marketing-project-team"
                                   data-datatable-target="statistic-marketing-project-team"
                                   data-datatable-clone-object="statistic-marketing-project-team-clone"
                                >
                                    <i class="fa fa-area-chart text-green"></i> <span>(项目)交付-团队贡献</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,71]))
                            <li>
                                <a href="javascript:void(0);" class="tab-control datatable-control"
                                   data-type="create"
                                   data-unique="y"
                                   data-id="statistic-marketing-client"
                                   data-title='<i class="fa fa-area-chart text-green"></i> (客户)交付看板'
                                   data-content=''

                                   data-datatable-type="create"
                                   data-datatable-unique="y"
                                   data-datatable-id="datatable-statistic-marketing-client"
                                   data-datatable-target="statistic-marketing-client"
                                   data-datatable-clone-object="statistic-marketing-client-clone"
                                >
                                    <i class="fa fa-area-chart text-green"></i> <span>(客户)交付看板</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif




                        @if(in_array($me->staff_category,[0,1,9]))
                        <li class="header margin-bottom-8px">销售统计</li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9]))
                            <li>
                                <a href="javascript:void(0);" class="tab-control datatable-control"
                                   data-type="create"
                                   data-unique="y"
                                   data-id="statistic-company-overview"
                                   data-title='<i class="fa fa-pie-chart text-orange"></i> 公司概览'
                                   data-content=''

                                   data-datatable-type="create"
                                   data-datatable-unique="y"
                                   data-datatable-id="datatable-statistic-company-overview"
                                   data-datatable-target="statistic-company-overview"
                                   data-datatable-clone-object="statistic-company-overview-clone"
                                >
                                    <i class="fa fa-pie-chart text-green"></i> <span>公司概览</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9]))
                            <li>
                                <a href="javascript:void(0);" class="tab-control datatable-control"
                                   data-type="create"
                                   data-unique="y"
                                   data-id="statistic-company-daily"
                                   data-title='<i class="fa fa-bar-chart text-orange"></i> 公司日报'
                                   data-content=''

                                   data-datatable-type="create"
                                   data-datatable-unique="y"
                                   data-datatable-id="datatable-statistic-company-daily"
                                   data-datatable-target="statistic-company-daily"
                                   data-datatable-clone-object="statistic-company-daily-clone"

                                   data-chart-id="eChart-statistic-company-daily"
                                >
                                    <i class="fa fa-bar-chart text-green"></i> <span>公司日报</span>
                                </a>
                            </li>
                            <li class="divider"></li>
                        @endif


                        @if(in_array($me->staff_category,[0,1,9,41]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li class="header margin-bottom-8px">员工统计</li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,41]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-caller-overview"
                               data-title='<i class="fa fa-bar-chart text-orange"></i> 坐席统计'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-caller-overview"
                               data-datatable-target="statistic-caller-overview"
                               data-datatable-clone-object="statistic-caller-overview-clone"
                            >
                                <i class="fa fa-bar-chart text-orange"></i> <span>坐席统计</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,41,61,71]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-caller-appealed"
                               data-title='<i class="fa fa-bar-chart text-orange"></i> 坐席申诉'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-caller-appealed"
                               data-datatable-target="statistic-caller-appealed"
                               data-datatable-clone-object="statistic-caller-appealed-clone"
                            >
                                <i class="fa fa-bar-chart text-orange"></i> <span>坐席申诉</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,41]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-caller-rank"
                               data-title='<i class="fa fa-line-chart text-orange"></i> 坐席排名'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-caller-rank"
                               data-datatable-target="statistic-caller-rank"
                               data-datatable-clone-object="statistic-caller-rank-clone"
                            >
                                <i class="fa fa-line-chart text-orange"></i> <span>坐席排名</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,41]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-caller-recent"
                               data-title='<i class="fa fa-bar-chart text-orange"></i> 近期成果'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-caller-recent"
                               data-datatable-target="statistic-caller-recent"
                               data-datatable-clone-object="statistic-caller-recent-clone"
                            >
                                <i class="fa fa-area-chart text-orange"></i> <span>近期成果</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif
                        @if(in_array($me->staff_category,[0,1,9,11,51]) && in_array($me->staff_position,[0,1,9,11,31,41,61]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-inspector-overview"
                               data-title='<i class="fa fa-pie-chart text-orange"></i> 质检统计'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-inspector-overview"
                               data-datatable-target="statistic-inspector-overview"
                               data-datatable-clone-object="statistic-inspector-overview-clone"
                            >
                                <i class="fa fa-pie-chart text-purple"></i> <span>质检统计</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif

{{--                        @if(in_array($me->staff_category,[0,1,9,11,61]))--}}
{{--                        <li>--}}
{{--                            <a href="javascript:void(0);" class="tab-control datatable-control"--}}
{{--                               data-type="create"--}}
{{--                               data-unique="y"--}}
{{--                               data-id="statistic-deliverer-overview"--}}
{{--                               data-title='<i class="fa fa-bar-chart text-orange"></i> 运营看板'--}}
{{--                               data-content=''--}}

{{--                               data-datatable-type="create"--}}
{{--                               data-datatable-unique="y"--}}
{{--                               data-datatable-id="datatable-statistic-deliverer-overview"--}}
{{--                               data-datatable-target="statistic-deliverer-overview"--}}
{{--                               data-datatable-clone-object="statistic-deliverer-overview-clone"--}}
{{--                            >--}}
{{--                                <i class="fa fa-bar-chart text-red"></i> <span>运营统计</span>--}}
{{--                            </a>--}}
{{--                        </li>--}}
{{--                        <li class="divider"></li>--}}
{{--                        @endif--}}


                    </ul>
                </li>
                @endif



                {{--销售统计--}}
                @if(in_array($me->staff_category,[0,1,9,11,71]))
                <li class="dropdown tasks-menu add-menu _none">

                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        销售统计 <span class="caret"></span>
                    </a>

                    <ul class="dropdown-menu right" role="menu">




                        {{--财务统计--}}
                        @if(in_array($me->staff_category,[0,1,9,11]))
                            <li class="divider _none"></li>
                            <li class="header _none" style="margin-bottom:9px;">财务统计</li>
                        @endif

                        @if(in_array($me->staff_category,[0,1,9,11]))
                            <li class="header _none">
                                <a href="{{ url('/finance/daily-list') }}">
                                    <i class="fa fa-pie-chart text-orange"></i> <span>财务日报</span>
                                </a>
                            </li>
                            <li class="divider _none"></li>
                        @endif



                    </ul>
                </li>
                @endif



                {{--销售统计--}}
                @if(in_array($me->staff_category,[0,1,9,11,71]) || ($me->staff_category == 41 && $me->staff_position ==31))
                <li class="dropdown tasks-menu add-menu">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        统计日报 <span class="caret"></span>
                    </a>
                    <ul class="dropdown-menu right" role="menu">


                        <li class="divider"></li>

                        @if(in_array($me->staff_category,[0,1,9,11,71]))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-list-project-daily"
                               data-title='<i class="fa fa-list text-green"></i> 项目日报'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-list-project-daily"
                               data-datatable-target="statistic-list-project-daily"
                               data-datatable-clone-object="statistic-list-project-daily-clone"
                            >
                                <i class="fa fa-list text-green"></i> <span>项目日报</span>
                            </a>
                        </li>
                        <li class="divider"></li>

                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-list-client-daily"
                               data-title='<i class="fa fa-list text-green"></i> 客户日报'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-list-client-daily"
                               data-datatable-target="statistic-list-client-daily"
                               data-datatable-clone-object="statistic-list-client-daily-clone"
                            >
                                <i class="fa fa-list text-green"></i> <span>客户日报</span>
                            </a>
                        </li>
                        <li class="divider"></li>

                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-list-project-show"
                               data-title='<i class="fa fa-bar-chart-o text-red"></i> 项目统计看板'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-list-project-show"
                               data-datatable-target="statistic-list-project-show"
                               data-datatable-clone-object="statistic-list-project-show-clone"
                            >
                                <i class="fa fa-bar-chart-o text-red"></i> <span>项目统计看板</span>
                            </a>
                        </li>
                        <li class="divider"></li>

                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-list-client-show"
                               data-title='<i class="fa fa-bar-chart-o text-red"></i> 客户统计看板'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-list-client-show"
                               data-datatable-target="statistic-list-client-show"
                               data-datatable-clone-object="statistic-list-client-show-clone"
                            >
                                <i class="fa fa-bar-chart-o text-red"></i> <span>客户统计看板</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif


                        @if(in_array($me->staff_category,[0,1,9,11,71]) || ($me->staff_category == 41 && $me->staff_position ==31))
                        <li>
                            <a href="javascript:void(0);" class="tab-control datatable-control"
                               data-type="create"
                               data-unique="y"
                               data-id="statistic-call-task-analysis"
                               data-title='<i class="fa fa-pie-chart text-red"></i> 任务分析'
                               data-content=''

                               data-datatable-type="create"
                               data-datatable-unique="y"
                               data-datatable-id="datatable-statistic-call-task-analysis"
                               data-datatable-target="statistic-call-task-analysis"
                               data-datatable-clone-object="statistic-call-task-analysis-clone"
                            >
                                <i class="fa fa-pie-chart text-red"></i> <span>任务分析</span>
                            </a>
                        </li>
                        <li class="divider"></li>
                        @endif


                    </ul>
                </li>
                @endif




                <!-- Messages: style can be found in dropdown.less-->
                <li class="dropdown messages-menu _none">
                    <!-- Menu toggle button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-envelope-o"></i>
                        <span class="label label-success">4</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header">You have 4 messages</li>
                        <li>
                            <!-- inner menu: contains the messages -->
                            <ul class="menu">
                                <li><!-- start message -->
                                    <a href="#">
                                        <div class="pull-left">
                                            <!-- User Image -->
                                            <img src="/AdminLTE/dist/img/user2-160x160.jpg" class="img-circle" alt="User Image">
                                        </div>
                                        <!-- Message title and timestamp -->
                                        <h4>
                                            Support Team
                                            <small><i class="fa fa-clock-o"></i> 5 mins</small>
                                        </h4>
                                        <!-- The message -->
                                        <p>Why not buy a new awesome theme?</p>
                                    </a>
                                </li>
                                <!-- end message -->
                            </ul>
                            <!-- /.menu -->
                        </li>
                        <li class="footer"><a href="#">See All Messages</a></li>
                    </ul>
                </li>
                <!-- /.messages-menu -->


                <!-- Notifications Menu -->
                <li class="dropdown notifications-menu">
                    <!-- Menu toggle button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-qrcode"></i>
{{--                        <span class="label label-warning">10</span>--}}
                        <span class="hidden-xs">售后中心</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header">
                            <i class="fa fa-user-plus"></i>
                            售后问题，售后中心为你服务
                        </li>
                        <li>
                            <!-- Inner Menu: contains the notifications -->
                            <ul class="menu">
                                <li><!-- start notification -->
                                    <a href="javascript:void(0);">
                                        <img src="/custom/dk/qr_code4.jpg" class="qr-code-image" alt="QR_code Image">
                                    </a>
                                </li>
                                <!-- end notification -->
                            </ul>
                        </li>
                        <li class="footer"><a href="javascript:void(0);"><i class="fa fa-weixin"></i>扫码添加微信</a></li>
                    </ul>
                </li>


                <!-- Tasks Menu -->
                <li class="dropdown tasks-menu _none">
                    <!-- Menu Toggle Button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="fa fa-flag-o"></i>
                        <span class="label label-danger">9</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header">You have 9 tasks</li>
                        <li>
                            <!-- Inner menu: contains the tasks -->
                            <ul class="menu">
                                <li><!-- Task item -->
                                    <a href="#">
                                        <!-- Task title and progress text -->
                                        <h3>
                                            Design some buttons
                                            <small class="pull-right">20%</small>
                                        </h3>
                                        <!-- The progress bar -->
                                        <div class="progress xs">
                                            <!-- Change the css width attribute to simulate progress -->
                                            <div class="progress-bar progress-bar-aqua" style="width: 20%" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100">
                                                <span class="sr-only">20% Complete</span>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <!-- end task item -->
                            </ul>
                        </li>
                        <li class="footer">
                            <a href="#">View all tasks</a>
                        </li>
                    </ul>
                </li>


                <!-- User Account Menu -->
                <li class="dropdown user user-menu">
                    <!-- Menu Toggle Button -->
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <!-- The user image in the navbar-->
                        @if(!empty($me->portrait_img))
                            <img src="{{ url(env('DOMAIN_CDN').'/'.$me->portrait_img) }}" class="user-image" alt="User">
                        @else
                            <img src="/AdminLTE/dist/img/user2-160x160.jpg" class="user-image" alt="User Image">
                        @endif
                        <!-- hidden-xs hides the username on small devices so only the image appears. -->
                        <span class="hidden-xs">{{ $me->name or '' }}</span>
                    </a>
                    <ul class="dropdown-menu">
                        <!-- The user image in the menu -->
                        <li class="user-header">
                            @if(!empty($me->portrait_img))
                                <img src="{{ url(env('DOMAIN_CDN').'/'.$me->portrait_img) }}" class="user-image" alt="User">
                            @else
                                <img src="/AdminLTE/dist/img/user2-160x160.jpg" class="user-image" alt="User Image">
                            @endif

                            <p>
                                {{ $me->name or '' }} <br><br>

                                @if($me->staff_position == 0)
                                @elseif($me->staff_position == 31) 部门总监
                                @elseif($me->staff_position == 41) 团队经理
                                @elseif($me->staff_position == 61) 小组主管
                                @endif

                                @if($me->staff_category == 0)
                                    <small>Super</small>
                                @elseif($me->staff_category == 1)
                                    <small>Boss</small>
                                @elseif($me->staff_category == 41)
                                    <small>客服部</small>
                                @elseif($me->staff_category == 51)
                                    <small>质检部</small>
                                @elseif($me->staff_category == 61)
                                    <small>复核部</small>
                                @elseif($me->staff_category == 71)
                                    <small>运营部</small>
                                @endif
                            </p>
                        </li>
                        <!-- Menu Body -->
                        <li class="user-body">
                            <div class="row _none">
                                <div class="col-xs-4 text-center">
                                    <a href="#">Followers</a>
                                </div>
                                <div class="col-xs-4 text-center">
                                    <a href="#">Sales</a>
                                </div>
                                <div class="col-xs-4 text-center">
                                    <a href="#">Friends</a>
                                </div>
                            </div>
                            <!-- /.row -->
                        </li>
                        <!-- Menu Footer-->
                        <li class="user-footer">
                            <div class="pull-left">

                                {{--<a href="{{ url('/my-account/my-profile-info-index') }}" class="btn btn-default btn-flat">个人资料</a>--}}
                                <a href="{{ url('/my-account/my-password-change') }}" class="btn btn-default btn-flat">修改密码</a>

{{--                                <a class="btn btn-default btn-flat tab-control"--}}
{{--                                   data-type="create"--}}
{{--                                   data-unique="y"--}}
{{--                                   data-id="my-profile-info-index"--}}
{{--                                   data-title='个人资料'--}}
{{--                                   data-content=''--}}
{{--                                >--}}
{{--                                    <i class="fa fa-user text-red _none"></i>--}}
{{--                                    <span>修改密码</span>--}}
{{--                                </a>--}}

                            </div>
                            <div class="pull-right">
                                <a href="{{ url('/logout') }}" class="btn btn-default btn-flat">退出</a>
                            </div>
                        </li>
                    </ul>
                </li>


                <!-- Control Sidebar Toggle Button -->
                @if($me->staff_category == 41)
                    <li class="_none-">
                        <a href="#" data-toggle="control-sidebar"><i class="fa fa-cube"></i> 项目要求</a>
                    </li>
                @endif


            </ul>
        </div>
    </nav>
</header>