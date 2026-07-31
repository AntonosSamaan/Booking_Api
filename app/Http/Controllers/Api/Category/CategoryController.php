<?php

namespace App\Http\Controllers\Api\Category;

use App\Exceptions\Category\CategoryException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;

/**
 * @group Categories
 *
 * Endpoints for managing event categories.
 */
class CategoryController extends Controller
{
    use ApiResponseTrait;

    /**
     * List all categories
     */
    public function index()
    {
        $categories = Category::all();

        return $this->success(CategoryResource::collection($categories));
    }

    /**
     * List all categories with their events
     */
    public function categoryAllEvents()
    {
        $categories = Category::with('events')->get();

        return $this->success(CategoryResource::collection($categories));
    }

    /**
     * Get a single category
     *
     * @urlParam id integer required The category ID. Example: 1
     */
    public function show($id)
    {
        $category = Category::find($id);

        if (! $category) {
            throw CategoryException::notFound();
        }

        return $this->success(new CategoryResource($category));
    }

    /**
     * Get a category with its events
     *
     * @urlParam id integer required The category ID. Example: 1
     */
    public function showCategoryWithEvents($id)
    {
        $category = Category::with('events')->find($id);

        if (! $category) {
            throw CategoryException::notFound();
        }

        return $this->success(new CategoryResource($category));
    }

    /**
     * Create a category
     *
     * @authenticated
     *
     * @bodyParam title string required Unique category title. Example: Music
     */
    public function create(Request $request)
    {
        // Throws ValidationException automatically on failure, handled by
        // the global handler in bootstrap/app.php (422, same as every
        // other module's Form Requests).
        $validated = $request->validate([
            'title' => 'required|string|max:255|unique:categories,title',
        ]);

        $category = Category::create([
            'title' => $validated['title'],
        ]);

        return $this->created(new CategoryResource($category), 'Category created successfully');
    }

    /**
     * Update a category
     *
     * @authenticated
     *
     * @urlParam id integer required The category ID. Example: 1
     * @bodyParam title string required Unique category title. Example: Concerts
     */
    public function update(Request $request, $id)
    {
        $category = Category::find($id);

        if (! $category) {
            throw CategoryException::notFound();
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255|unique:categories,title,' . $id,
        ]);

        $category->update([
            'title' => $validated['title'],
        ]);

        return $this->success(new CategoryResource($category), 'Category updated successfully');
    }

    /**
     * Delete a category
     *
     * @authenticated
     *
     * @urlParam id integer required The category ID. Example: 1
     */
    public function destroy($id)
    {
        $category = Category::find($id);

        if (! $category) {
            throw CategoryException::notFound();
        }

        $category->delete();

        return $this->success(message: 'Category deleted successfully');
    }
}
