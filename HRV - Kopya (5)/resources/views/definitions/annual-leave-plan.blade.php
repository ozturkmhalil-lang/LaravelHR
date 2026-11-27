@extends('layout.mainlayout')
@section('content')

	<div class="page-wrapper">
		<div class="content">

			<div class="d-md-flex d-block align-items-center justify-content-between page-breadcrumb mb-3">
				<div class="my-auto mb-2">
					<h2 class="mb-1">Yıllık İzin Planı</h2>
					<nav>
						<ol class="breadcrumb mb-0">
							<li class="breadcrumb-item">
								<a href="{{url('index')}}"><i class="ti ti-smart-home"></i></a>
							</li>
							<li class="breadcrumb-item">Super Admin</li>
							<li class="breadcrumb-item">İzin</li>
							<li class="breadcrumb-item active" aria-current="page">Yıllık İzin Planı</li>
						</ol>
					</nav>
				</div>
			</div>

			<livewire:annual-leave-plan />

		</div>
	</div>

@endsection
