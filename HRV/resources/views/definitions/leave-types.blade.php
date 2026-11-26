@extends('layout.mainlayout')
@section('content')

    <!-- ========================
        Start Page Content
    ========================= -->

	<div class="page-wrapper">

		<!-- Start Content -->
		<div class="content">

			<!-- Breadcrumb -->
			<div class="d-md-flex d-block align-items-center justify-content-between page-breadcrumb mb-3">
				<div class="my-auto mb-2">
					<h2 class="mb-1">İzin Türleri</h2>
					<nav>
						<ol class="breadcrumb mb-0">
							<li class="breadcrumb-item">
								<a href="{{url('index')}}"><i class="ti ti-smart-home"></i></a>
							</li>
							<li class="breadcrumb-item">Admin</li>
							<li class="breadcrumb-item">Tanımlar</li>
							<li class="breadcrumb-item active" aria-current="page">İzin Türleri</li>
						</ol>
					</nav>
				</div>
				<div class="d-flex my-xl-auto right-content align-items-center flex-wrap ">
					<div class="head-icons ms-2">
						<a href="javascript:void(0);" class="" data-bs-toggle="tooltip" data-bs-placement="top"
							data-bs-original-title="Collapse" id="collapse-header">
							<i class="ti ti-chevrons-up"></i>
						</a>
					</div>
				</div>
			</div>
			<!-- /Breadcrumb -->

			{{-- ══════════════════════════════════════════════ --}}
			{{-- Livewire: Stat kartları + Tablo + Modal (CRUD)  --}}
			{{-- ══════════════════════════════════════════════ --}}
			<livewire:leave-type-management />

		</div>
		<!-- End Content -->

	</div>

    <!-- ========================
        End Page Content
    ========================= -->

@endsection
