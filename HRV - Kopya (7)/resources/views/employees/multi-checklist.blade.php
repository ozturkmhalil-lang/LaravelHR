@extends('layout.mainlayout')
@section('content')

	<div class="page-wrapper">
		<div class="content">

			<div class="d-md-flex d-block align-items-center justify-content-between page-breadcrumb mb-3">
				<div class="my-auto mb-2">
					<h2 class="mb-1">Çoklu Kontrol Listesi</h2>
					<nav>
						<ol class="breadcrumb mb-0">
							<li class="breadcrumb-item">
								<a href="{{url('index')}}"><i class="ti ti-smart-home"></i></a>
							</li>
							<li class="breadcrumb-item">Çalışanlar</li>
							<li class="breadcrumb-item">Kontrol Listeleri</li>
							<li class="breadcrumb-item active" aria-current="page">Çoklu Doldurma</li>
						</ol>
					</nav>
				</div>
			</div>

			<livewire:multi-checklist-management />

		</div>
	</div>

@endsection
