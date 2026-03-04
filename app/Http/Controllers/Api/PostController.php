<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $posts = Post::all();
            return response()->json([
                'status' => true,
                'message' => 'Successfully fetch all posts',
                'posts' => $posts,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to fetch All Post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatePost = Validator::make($request->all(), [
            'title' => 'required|string|max:50',
            'description' => 'required|string|min:20',
            'image' => 'required|mimes:png,jpg,jpeg,gif|max:3000',
            'multi_images' => 'required|array',
            'multi_images.*' => 'mimes:png,jpg,jpeg,gif|max:3000',
            'is_active' => 'required',
        ]);

        if ($validatePost->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validatePost->errors()->all(),
            ], 422);
        }

        try {

            $fileName = null;
            $multiFileName = null;

            // Single Image
            if ($img = $request->file('image')) {
                $fileName = uniqid('image_') . '.' . $img->getClientOriginalExtension();
                $img->move(public_path('uploads/image'), $fileName);
            }

            // Multi image
            $multipleImages = [];
            if ($multiImg = $request->file('multi_images')) {
                foreach ($multiImg as $img) {
                    $multiFileName = uniqid('image_') . '.' . $img->getClientOriginalExtension();
                    $img->move(public_path('uploads/images'), $multiFileName);
                    $multipleImages[] = $multiFileName;
                }
                $toString = implode(', ', $multipleImages);
            }


            $post = Post::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'description' => $request->description,
                'image' => $fileName,
                'multi_images' => $toString,
                'is_active' => $request->is_active,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Post created Successfully',
                'post' => $post,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to create post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $post = Post::findOrFail($id);
            return response()->json([
                'status' => true,
                'message' => 'Post fetch Successfully',
                'post' => $post,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to fetch post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $post = Post::findOrFail($id);
        $validatePost = Validator::make($request->all(), [
            'title' => 'required|string|max:50',
            'description' => 'required|string|min:20',
            'image' => 'required|mimes:png,jpg,jpeg,gif|max:3000',
            'multi_images' => 'required|array',
            'multi_images.*' => 'mimes:png,jpg,jpeg,gif|max:3000',
            'is_active' => 'required',
        ]);

        if ($validatePost->fails()) {
            return response()->json([
                'status' => false,
                'error' => $validatePost->errors()->all(),
            ], 422);
        }

        try {
            $oldImage = $post->image;
            $oldMultiImage = $post->multi_images;

            $fileName = null;
            $multiFileName = null;

            // Single Image
            if ($img = $request->file('image')) {
                $fileName = uniqid('image_') . '.' . $img->getClientOriginalExtension();
                $img->move(public_path('uploads/image'), $fileName);
                if ($oldImage && file_exists(public_path('uploads/image/' . $oldImage))) {
                    unlink(public_path('uploads/image/' . $oldImage));
                }
            } else {
                $fileName = $oldImage;
            }

            // Multi image
            $multipleImages = [];
            if ($multiImg = $request->file('multi_images')) {
                foreach ($multiImg as $img) {
                    $multiFileName = uniqid('image_') . '.' . $img->getClientOriginalExtension();
                    $img->move(public_path('uploads/images'), $multiFileName);
                    $multipleImages[] = $multiFileName;
                }
                $toString = implode(', ', $multipleImages);

                if ($oldMultiImage) {
                    $files = explode(', ', $oldMultiImage);
                    foreach ($files as $file) {
                        if ($file && file_exists(public_path('uploads/images/' . $file))) {
                            unlink(public_path('uploads/images/' . $file));
                        }
                    }
                }
            } else {
                $multiFileName = $oldMultiImage;
            }


            $post->update([
                'title' => $request->title,
                'description' => $request->description,
                'image' => $fileName,
                'multi_images' => $toString,
                'is_active' => $request->is_active,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Post updated Successfully',
                'post' => $post,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to updated post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $post = Post::findOrFail($id);
            $image = $post->image;
            $multiImg = $post->multi_images;
            $post->delete();

            if ($image && file_exists(public_path('uploads/image/' . $image))) {
                unlink(public_path('uploads/image/' . $image));
            }

            if ($multiImg) {
                $files = explode(', ', $multiImg);
                foreach ($files as $file) {
                    if ($file && file_exists(public_path('uploads/images/' . $file))) {
                        unlink(public_path('uploads/images/' . $file));
                    }
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Post deleted Successfully',
                'post' => $post,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to delete post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
