<?php

    declare(strict_types = 1);

    namespace Application\Controller;

    use Application\Core\Controller;
    use Application\model\classes\Query;
    use Application\model\classes\Validate;

    class RegisterController extends Controller 
    {
        public function __construct(
            private Validate $validate,
            private Query $query
        ) {}

        /** Show register view */
        public function index(): void {
            $this->render('register/register_view.twig', [
                'menus'     =>  $this->showNavLinks(),
                'session'   =>  $_SESSION,
                'active'    =>  'registration',
            ]);
        }

        /** Register a new user */
        public function new(): void {                                               
            if($_SERVER['REQUEST_METHOD'] == 'POST') { 
                    
		        // Get values from register form                  
		        $fields = [
		            'user_name' =>  $this->validate->test_input(strtolower($_REQUEST['user_name'])),
		            'email'     =>  $this->validate->validate_email($_POST['email']) ? $this->validate->test_input(strtolower($_POST['email'])): null,
		            'password'  =>  $_POST['password'] === $_POST['repeat_password'] ? $this->validate->test_input($_POST['password']) : "",
		        ];                    
		        
		        // Test if the e-mail is in use by other user
		        $result = $this->query->selectOneBy('users', 'email', $fields['email']);                    

		        if($result) {
		            $this->render('register/register_view.twig', [
		                'error_message' =>  'The user is already in use.',
		                'fields'        =>  $fields,
		                'menus'         =>  $this->showNavLinks(),
		                'active'        =>  'registration',
		            ]);
		        }
		        else {
		            // Test if passwords are equals
		            if(empty($fields['password'])) {
		                $fields['password'] = $this->validate->test_input($_REQUEST['password']);

		                $this->render('register/register_view.twig', [
		                    'menus'         =>  $this->showNavLinks(),
		                    'error_message' =>  "Passwords are not equals", 
		                    'fields'        =>  $fields,
		                    'active'        =>  'registration',              
		                ]);                         
		            }
		            else {
		                // Validate form
		                $ok = $this->validate->validate_form($fields);
		                
		                if($ok) {                        
		                    // Register the user
		                    $this->query->insertInto('users', $fields);

		                    $this->render('register/register_view.twig', [
		                        'menus'         =>  $this->showNavLinks(),
		                        'message'       =>  "User registered successfully",
		                        'active'        =>  'registration',                                                  
		                    ]);                                                
		                } 
		            }
		        }                                                                                                                                                                          
		    }
		    else {
		        throw new \Exception("Service unavailable", 1);                    
		    }                                                           
        }
    }  
?>
