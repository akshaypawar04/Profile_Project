package com.Profile.service;

import java.util.List;

import org.springframework.stereotype.Service;

import com.Profile.entity.Profile;
import com.Profile.repository.ProfileRepository;

@Service
public class ProfileService {

    private final ProfileRepository repository;

    public ProfileService(ProfileRepository repository) {
        this.repository = repository;
    }

    public List<Profile> searchByName(String name) {
        return repository.findByFnameIgnoreCase(name);
    }
  
}
   