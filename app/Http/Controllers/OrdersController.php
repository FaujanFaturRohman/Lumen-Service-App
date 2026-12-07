<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class OrdersController extends Controller
{
    // GET /orders
    public function index(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (Gate::denies('read-all-orders')) {
            return $this->forbidden($format);
        }

        // Admin melihat semua pesanan, editor hanya miliknya
        $query = Gate::allows('read-all-as-admin')
            ? Order::query()
            : Order::where('user_id', Auth::user()->id);
        ;

        return $this->paginated($query, 'Daftar pesanan', $format);
    }

    // GET /orders/{id}
    public function show(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $order = Order::find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        // Admin boleh semua order, editor hanya order miliknya
        if (Gate::denies('read-order', $order)) {
            return $this->forbidden($format);
        }

        return $this->respond([
            'message' => 'Detail pesanan',
            'data' => $order->toArray(),
        ], 200, $format);
    }

    // POST /orders
    public function store(Request $request)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        if (!$this->isJsonContent($request)) {
            return response('Unsupported Media Type', 415);
        }

        // Hanya admin dan editor yang boleh membuat order
        if (Gate::denies('create-order')) {
            return $this->forbidden($format);
        }

        if ($error = $this->validationFailed($request, $this->rules(), $format)) {
            return $error;
        }

        $order = Order::create(
            ['user_id' => Auth::user()->id] + $request->only((new Order)->getFillable())
        );

        return $this->respond([
            'message' => 'Pesanan berhasil dibuat',
            'data' => $order->fresh()->toArray(),
        ], 201, $format);
    }

    // PUT /orders/{id}
    public function update(Request $request, $id)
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

        // Admin boleh semua order, editor hanya order miliknya
        if (Gate::denies('update-order', $order)) {
            return $this->forbidden($format);
        }

        if ($error = $this->validationFailed($request, $this->rules($id), $format)) {
            return $error;
        }

        // user_id (pemilik order) tidak boleh diubah lewat request
        $order->update($request->only(array_diff($order->getFillable(), ['user_id'])));

        return $this->respond([
            'message' => 'Pesanan berhasil diperbarui',
            'data' => $order->fresh()->toArray(),
        ], 200, $format);
    }

    // DELETE /orders/{id}
    public function destroy(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $order = Order::find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        // Admin boleh hapus semua order, editor hanya order miliknya
        if (Gate::denies('delete-order', $order)) {
            return $this->forbidden($format);
        }

        $order->delete();

        return $this->respond([
            'message' => 'Pesanan berhasil dihapus',
        ], 200, $format);
    }
    // POST /orders/{id}/image -> upload image untuk order (form-data, key: image)
    public function uploadImage(Request $request, $id)
    {
        $format = $this->getFormat($request);
        if (!$format) {
            return response('Not Acceptable!', 406);
        }

        $order = Order::find($id);
        if (!$order) {
            return $this->notFound('Pesanan', $id, $format);
        }

        // Admin boleh semua order, editor hanya order miliknya
        if (Gate::denies('update-order', $order)) {
            return $this->forbidden($format);
        }

        if (
            $error = $this->validationFailed($request, [
                'image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            ], $format)
        ) {
            return $error;
        }

        $file = $request->file('image');
        $imageName = 'order_' . $order->id . '_' . time();   // tanpa ekstensi

        // hapus image sebelumnya
        if ($order->image) {
            $old = storage_path('uploads/image_order') . '/' . basename($order->image);
            if (is_file($old)) {
                unlink($old);
            }
        }

        $file->move(storage_path('uploads/image_order'), $imageName);
        $order->image = $imageName;
        $order->save();

        $data = $order->toArray();
        $data['image_url'] = url('/public/orders/image/' . $imageName);

        return $this->respond([
            'message' => 'Image berhasil diupload',
            'data' => $data,
        ], 200, $format);
    }

    // Aturan validasi pesanan
    private function rules($id = null)
    {
        return [
            'customer_name' => 'required|string|min:3|max:100',
            'product_name' => 'required|string|min:3|max:100',
            'quantity' => 'required|integer|min:1',
            'total_price' => 'required|integer|min:0',
            'order_date' => 'required|date',
            'status' => 'nullable|in:pending,paid,shipped,cancelled',
        ];
    }

}
