<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\OutletHasUser;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class OutletController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    function __construct()
    {
        $this->middleware('permission:outlet.management|outlet.create|outlet.edit|outlet.delete', ['only' => ['index', 'store']]);
        $this->middleware('permission:outlet.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:outlet.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:outlet.delete', ['only' => ['destroy']]);
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Outlet::orderBy("id", "desc")->get();
            return  DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('active', function ($row) {
                    $active = route('outlet.active', [$row->id, 0]);
                    $inactive = route('outlet.active', [$row->id, 1]);
                    return view('admin.action.active', compact('active', 'inactive', 'row'));
                })
                        
                ->addColumn('action', function ($row) {
                    $id = $row->id;
                    $edit = route('outlet.edit', $id);
                    $delete = route('outlet.destroy', $id);
                    $url = route('addusers', $id);
                    return view('admin.action.action', compact('id', 'edit', 'delete', 'url'));
                })
                ->rawColumns(['active'])

                ->rawColumns(['action'])
                ->make(true);
        }
        return view('admin.outlet.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.outlet.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $input = $this->validatedInput($request, new Outlet());
        try {
            Outlet::create($input);

            return redirect()->route('outlet.index')->with('success', ' Successfully Added.');
        } catch (Exception $e) {
            return redirect()->route('outlet.index')->with('success', $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Outlet  $outlet
     * @return \Illuminate\Http\Response
     */
    public function show(Outlet $outlet)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Outlet  $outlet
     * @return \Illuminate\Http\Response
     */
    public function edit(Outlet $outlet)
    {
        return view('admin.outlet.edit', compact('outlet'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Outlet  $outlet
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Outlet $outlet)
    {
        $input = $this->validatedInput($request, $outlet);
        try {
            $outlet->update($input);

            return redirect()->route('outlet.index')->with('success', ' Successfully Added.');
        } catch (Exception $e) {
            return redirect()->route('outlet.index')->with('success', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Outlet  $outlet
     * @return \Illuminate\Http\Response
     */
    public function destroy(Outlet $outlet)
    {
        try {
            $outlet->delete();

            return redirect()->route('outlet.index')->with('success', ' Successfully Deleted.');
        } catch (Exception $e) {
            return redirect()->route('outlet.index')->with('success', $e->getMessage());
        }
    }
    /**
     * Validate the outlet form and turn it into model attributes, including the
     * optional invoice logo and the optional outlet-specific Pathao settings.
     */
    private function validatedInput(Request $request, Outlet $outlet): array
    {
        $useOwnPathao = $request->boolean('use_own_pathao');

        $request->validate([
            'outlet_name' => 'required|string',
            'mobile' => 'required|min:11',
            'invoice_logo' => 'nullable|image|mimes:png,jpg,jpeg,gif|max:2048',
            'use_own_pathao' => 'nullable|boolean',
            'pathao_store_id' => $useOwnPathao ? 'required|integer|min:1' : 'nullable',
            'pathao_client_id' => 'nullable|string|max:255',
            'pathao_username' => $useOwnPathao ? 'nullable|required_with:pathao_client_id|string|max:255' : 'nullable|string|max:255',
            // A blank secret or password on edit keeps the stored one.
            'pathao_client_secret' => [
                'nullable', 'string',
                Rule::requiredIf($useOwnPathao && $request->filled('pathao_client_id') && blank($outlet->pathao_client_secret)),
            ],
            'pathao_password' => [
                'nullable', 'string',
                Rule::requiredIf($useOwnPathao && $request->filled('pathao_client_id') && blank($outlet->pathao_password)),
            ],
        ], [
            'pathao_store_id.required' => 'Pathao Store ID is required when the outlet uses its own Pathao settings.',
            'pathao_username.required_with' => 'Pathao username (email) is required with a client ID.',
            'pathao_client_secret.required' => 'Pathao client secret is required with a client ID.',
            'pathao_password.required' => 'Pathao password is required with a client ID.',
        ]);

        $input = $request->only(['outlet_name', 'mobile', 'address', 'details', 'is_active_courier_gateway', 'is_active']);
        $input['use_own_pathao'] = $useOwnPathao;

        if ($useOwnPathao) {
            $input['pathao_store_id'] = $request->pathao_store_id;

            if ($request->filled('pathao_client_id')) {
                // Own merchant account.
                $input['pathao_client_id'] = $request->pathao_client_id;
                $input['pathao_username'] = $request->pathao_username;
                if ($request->filled('pathao_client_secret')) {
                    $input['pathao_client_secret'] = $request->pathao_client_secret;
                }
                if ($request->filled('pathao_password')) {
                    $input['pathao_password'] = $request->pathao_password;
                }
            } else {
                // Own store on the default account: forget any old credentials.
                $input['pathao_client_id'] = null;
                $input['pathao_client_secret'] = null;
                $input['pathao_username'] = null;
                $input['pathao_password'] = null;
            }
        }

        // Invoice logo: a new upload replaces the old one; "remove" goes back to the default logo.
        if ($request->hasFile('invoice_logo')) {
            $this->deleteLogoFile($outlet->invoice_logo);
            $input['invoice_logo'] = imageUp($request->file('invoice_logo'));
        } elseif ($request->boolean('remove_invoice_logo')) {
            $this->deleteLogoFile($outlet->invoice_logo);
            $input['invoice_logo'] = null;
        }

        return $input;
    }

    private function deleteLogoFile(?string $file): void
    {
        if ($file && file_exists(public_path('uploads/' . $file))) {
            unlink(public_path('uploads/' . $file));
        }
    }

    public function active($id, $status)
    {

        $data = Outlet::find($id);
        $data->is_active = $status;
        $data->save();
        return redirect()->route('outlet.index')->with('success', 'Active Status Updated');
    }
    public function addUser($id)
    {
        $id = $id;
        $outlet = OutletHasUser::where('outlet_id', $id)->get();
        $data = User::all();

        if (is_null($outlet)) {
            $bol = false;
            return view('admin.outlet.add_user', compact('data', 'id', 'bol', 'outlet'));
        } else {
            return view('admin.outlet.add_user', compact('data', 'id', 'outlet'));
        }
    }
    public function storeUser(Request $request)
    {

        $data = array();
        $outlet = OutletHasUser::where('outlet_id', $request->id)->get();

        $users = $request->user;

        if (!empty($outlet)) {
            foreach ($outlet as $item) {
                OutletHasUser::where('outlet_id', $request->id)->delete();
            }
            foreach ($users as $key => $item) {
                $data['outlet_id'] = $request->id;
                $data['user_id'] = $item;
                $data['added_by'] = Auth::user()->id;
                DB::table('outlet_has_users')->insert($data);
            }
        }

        return redirect()->route('outlet.index')->with('success', 'User in outlet added successfully');
    }
}
