@include('pdf.bast', [
    'isReturn' => true,
    'giver' => $user,
    'giver_position' => $user_position ?? 'N/A',
    'receiver' => $admin,
    'receiver_position' => $admin_position ?? 'N/A',
])
