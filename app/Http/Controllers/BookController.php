<?php

namespace App\Http\Controllers;

use App\Actions\CreateBook;
use App\Http\Requests\BookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $books = Book::all();

        return response()->json(
        BookResource::collection($books)
        );
    }

    // for finding books by name or category
    public function searchBooks(Request $request)
    {
        $name = $request->name;
        $categoryID = $request->category;

        //this is for classify books only if requested
        //the whereHas asks for relation with category wich is exists in book model and apply this
        //give me all books that has category = 'bla'
        $books = Book::when($categoryID , function($query , $categoryID)
        {
            $query->whereHas('category' , fn($q) => $q->where('id' , $categoryID));
        })->when($name , fn($query , $name) => $query->where('name' , 'LIKE' , "%{$name}%"))->get();

        //$books = Book::where('name' , 'LIKE' , "{$name}%")->get();
        return response()->json(
            BookResource::collection($books)
        );

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BookRequest $request)
    {
        
        Gate::authorize('create',Book::class);
        //safe fun returns an array that can be used in collect fun

        $newBook = CreateBook::handle($request->safe()->all());
        if(!$newBook)
            {
                return response()->json([
                "message"=>"error happened while adding the book",
                "status" => false,
                ],
                422
                );
            }
        return response()->json([
            "message"=>"the book added successfuly",
          "book" =>  new BookResource($newBook),
        ],
        201
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id) //here i can use "Book $book" instead
    {                        // but i ignor it to return my own message below
        $book=Book::find($id);
        if(!$book){
            return response()->json([
                'message'=>"sorry .. this book is not found"
            ],404);
        }
        return new BookResource($book);
    }

    
    public function getFavorites(Request $request)
    {
        return response()->json(
            BookResource::Collection(Auth::user()->favorites()->get()),
        );
    }

    public function addFavorite(Request $request)
    {
        if(!Book::find($request->book_id))
            return response()->json(['message' => 'book is not found !'] , 422);
        
        Auth::user()->favorites()->attach($request->book_id);

        return response()->json([
            'message' => 'book added successfully.'
        ] , 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BookRequest $request, Book $book)
    {
         Gate::authorize('update',$book);
         $validated =collect( $request->safe()->all())->toArray();
          $validated['category_id'] = DB::table('categories')->where("name","=",request('category'))->value('id');

          if(isset($request['image']))
            {
                $validated['image_path'] = $request['image']->store('books' , 'public');
            }
            $book->update($validated);

            return response()->json([
             'book'=>  new BookResource($book)
          ]  );

    }

    public function getCategories(Request $request)
    {
        return response()->json(
            Category::all()
        );
    }
}
