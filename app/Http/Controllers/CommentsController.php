<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentsController extends Controller
{
    // GET /orders/{id}/comments -> daftar komentar pada order, lengkap dengan object user
    public function index(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $order = Order::find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        $comments = $order->comments()->with('user:id,name')->orderBy('id')->get();

        return $this->respond([
            'message' => 'Daftar komentar',
            'data' => $comments->toArray(),
        ], 200, $format);
    }

    // POST /orders/{id}/comments -> user yang login memberi komentar
    public function store(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (!$this->isJsonContent($request)) {
            return response('Unsupported Media Type', 415);
        }

        $order = Order::find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        if ($error = $this->validationFailed($request, ['comment' => 'required|string|min:3'], $format)) {
            return $error;
        }

        $user = Auth::user();

        // order_id otomatis terisi lewat relationship comments()
        $comment = $order->comments()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'comment' => $request->input('comment'),
        ]);

        return $this->respond([
            'message' => 'Komentar berhasil ditambahkan',
            'data' => $comment->load('user:id,name')->toArray(),
        ], 201, $format);
    }
}