<!DOCTYPE html>

<html lang="en">
@include('templates.partials.head')

<body class="hold-transition layout-top-nav layout-navbar-fixed ark-app">
<script>try{if(localStorage.getItem('ark-theme')==='dark'){document.body.classList.add('dark-mode');}}catch(e){}</script>
    <div class="wrapper">

        @include('templates.partials.navbar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <div class="content-header">
                <div class="container">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            @yield('title_page')
                        </div><!-- /.col -->
                        @include('templates.partials.breadcrumb')
                    </div><!-- /.row -->
                </div><!-- /.container-fluid -->
            </div>
            <!-- /.content-header -->

            <!-- Main content -->
            <div class="content">
                <div class="container">

                    @include('templates.partials.dashboard-error-alert')

                    @yield('content')

                </div><!-- /.container-fluid -->
            </div>
            <!-- /.content -->
        </div>
        <!-- /.content-wrapper -->

        @include('templates.partials.footer')

    </div>
    <!-- ./wrapper -->

    @include('templates.partials.powitheta-sync-ticker')

    <!-- Coal Price Ticker -->
    @include('templates.partials.coal-ticker')

    <!-- REQUIRED SCRIPTS -->
    @include('templates.partials.scripts')

</body>

</html>
