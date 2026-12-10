<?php

namespace App\Http\Controllers;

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
        $category = $request->category;

        //this is for classify books only if requested
        //the whereHas asks for relation with category wich is exists in book model and apply this
        //give me all books that has category = 'bla'
        $books = Book::when($category , function($query , $category)
        {
            $query->whereHas('category' , fn($q) => $q->where('name' , $category));
        })->when($name , fn($query , $name) => $query->where('name' , 'LIKE' , "%{$name}%"))->get();

        //$books = Book::where('name' , 'LIKE' , "{$name}%")->get();
        return response()->json(
            BookResource::collection($books)
        );

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create',Book::class);

     $newBook =  Book::create([
            'name'=>request('name'),
        'description'=>request('description'),
        'author'=>request('author'),
        'copies'=>request('copies'),
        'price'=>request('price'),
        'image_path'=>request('imag_path'),
        'category_id'=>DB::table('categories')->where("name","=",request('category'))->value('id'),
        ]);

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
                'message'=>"sorry .. this book not found"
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
    public function update(Request $request, Book $book)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        //
    }
}
