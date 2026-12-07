<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderComment;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    // GET /public/orders
    public function index(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        return $this->paginated(Order::with('user:id,name'), 'Daftar pesanan (publik)', $format);
    }

    // GET /public/orders/{id}
    public function show(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $order = $order = Order::with('user:id,name')->find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        $data = $order->toArray();
        $data['comments'] = OrderComment::where('order_id', $id)->orderBy('id')->get()->toArray();

        return $this->respond([
            'message' => 'Detail pesanan (publik)',
            'data' => $data,
        ], 200, $format);
    }

    // POST /public/orders  -> memberi komentar pada pesanan
    public function create(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (!$this->isJsonContent($request)) {
            return response('Unsupported Media Type', 415);
        }

        if (
            $error = $this->validationFailed($request, [
                'order_id' => 'required|integer|exists:orders,id',
                'name' => 'required|string|min:3|max:100',
                'comment' => 'required|string|min:3',
            ], $format)
        ) {
            return $error;
        }

        $comment = OrderComment::create($request->only(['order_id', 'name', 'comment']));

        return $this->respond([
            'message' => 'Komentar berhasil ditambahkan',
            'data' => $comment->fresh()->toArray(),
        ], 201, $format);
    }
    // GET /public/orders/image/{imageName} -> menampilkan image order
    public function image($imageName)
    {
        $path = storage_path('uploads/image_order') . '/' . basename($imageName);

        if (is_file($path)) {
            return response(file_get_contents($path), 200)
                ->header('Content-Type', mime_content_type($path));
        }

        return response()->json(['message' => 'Image not found'], 404);
    }
}