<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $books = Book::all()->map(function (Book $book) {
          return new BookResource($book);
        });

        return response()->json(
          $books
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        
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

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Book $book)
    {
        //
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
