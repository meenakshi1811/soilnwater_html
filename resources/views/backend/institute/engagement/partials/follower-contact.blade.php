{{-- A follower's email and phone, in the Followers DataTable (InstituteEngagementPortalController) --}}
@if($follower->email)<div>{{ $follower->email }}</div>@endif
@if($follower->phone_number)<div>{{ $follower->phone_number }}</div>@endif
